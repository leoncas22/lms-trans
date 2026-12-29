<?php

namespace Tests\Feature\Concurrency;

use App\Actions\Organization\AcceptInvitation;
use App\Actions\Organization\CreateInvitation;
use App\Actions\Platform\ChangeAccountStatus;
use App\Enums\CompanyRole;
use App\Enums\LockType;
use App\Enums\PlatformRole;
use App\Enums\UserStatus;
use App\Models\Company;
use App\Models\CompanyMembership;
use App\Models\Invitation;
use App\Models\PlatformRoleAssignment;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Concerns\RunsConcurrently;
use Tests\TestCase;

/** A lock that meets another request at the same moment. This process is one side, the worker the other. */
class EmergencyLockRaceTest extends TestCase
{
    use RunsConcurrently;

    private User $superAdmin;

    private CompanyMembership $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpConcurrency();
        $this->superAdmin = $this->user();
        PlatformRoleAssignment::query()->forceCreate(['user_id' => $this->superAdmin->id, 'role' => PlatformRole::SuperAdmin]);
        $this->admin = CompanyMembership::factory()->for($this->company())->for($this->user())->withRoles(CompanyRole::CompanyAdmin)->create();
    }

    private function company(): Company
    {
        return Company::factory()->create(['code' => 'RACE-'.fake()->unique()->numberBetween(1000, 9999)]);
    }

    private function user(): User
    {
        return User::factory()->create(['email' => 'race-'.fake()->unique()->uuid().'@example.com']);
    }

    /** The company is one the locked person does not belong to, so only the invitation leads to its lock. */
    private function invitationElsewhere(User $invited): Invitation
    {
        return Invitation::factory()->for($this->company())->withRoles(CompanyRole::Employee)->create(['email' => $invited->email, 'invited_by' => $this->admin->user_id]);
    }

    private function lockAccount(LockType $type = LockType::Security, bool $isEmergency = true): void
    {
        app(ChangeAccountStatus::class)->lock($this->admin->user, $this->superAdmin, $type, 'Suspected theft.', $isEmergency ? [$this->admin->company->public_id] : []);
    }

    private function addSecondAdministrator(): void
    {
        CompanyMembership::factory()->for($this->admin->company)->for($this->user())->withRoles(CompanyRole::CompanyAdmin)->create();
    }

    /**
     * @return array<string, array{bool}>
     */
    public static function securityLocks(): array
    {
        return ['emergency' => [true], 'another administrator is left' => [false]];
    }

    #[DataProvider('securityLocks')]
    public function test_an_invitation_accepted_first_stays_accepted(bool $isEmergency): void
    {
        $isEmergency || $this->addSecondAdministrator();
        $invitation = $this->invitationElsewhere($invited = $this->user());

        DB::beginTransaction();
        app(AcceptInvitation::class)->withAccount($invitation, $invited);
        $worker = $this->startWorker('security-lock', $this->admin->user_id, $this->superAdmin->id);
        $this->assertWaits($worker);
        DB::commit();

        $this->assertSame('done', $this->resultOf($worker));
        $this->assertNotNull($invitation->fresh()->accepted_at);
        $this->assertNull($invitation->fresh()->revoked_at);
        $this->assertDatabaseHas('company_memberships', ['company_id' => $invitation->company_id, 'user_id' => $invited->id, 'status' => 'ACTIVE']);
        $this->assertFalse($this->admin->user->fresh()->isActive());
    }

    #[DataProvider('securityLocks')]
    public function test_an_invitation_revoked_first_cannot_be_accepted(bool $isEmergency): void
    {
        $isEmergency || $this->addSecondAdministrator();
        $invitation = $this->invitationElsewhere($invited = $this->user());

        DB::beginTransaction();
        $this->lockAccount(isEmergency: $isEmergency);
        $worker = $this->startWorker('accept', $invitation->id, $invited->id);
        $this->assertWaits($worker);
        DB::commit();

        $this->assertSame('refused', $this->resultOf($worker));
        $this->assertNotNull($invitation->fresh()->revoked_at);
        $this->assertNull($invitation->fresh()->accepted_at);
        $this->assertDatabaseMissing('company_memberships', ['company_id' => $invitation->company_id, 'user_id' => $invited->id]);
    }

    public function test_an_administrative_lock_leaves_an_invitation_that_is_being_accepted_alone(): void
    {
        $this->addSecondAdministrator();
        $invitation = $this->invitationElsewhere($invited = $this->user());

        DB::beginTransaction();
        $this->lockAccount(LockType::Administrative, isEmergency: false);
        $worker = $this->startWorker('accept', $invitation->id, $invited->id);
        $this->assertWaits($worker);
        DB::commit();

        $this->assertSame('done', $this->resultOf($worker));
        $this->assertNotNull($invitation->fresh()->accepted_at);
        $this->assertNull($invitation->fresh()->revoked_at);
    }

    /** Only the first lock counts. The second finds the account locked and changes neither the type nor the rest. */
    public function test_two_locks_of_different_types_do_not_mix(): void
    {
        $this->addSecondAdministrator();
        $invitation = $this->invitationElsewhere($this->user());

        DB::beginTransaction();
        $this->lockAccount(isEmergency: false);
        $worker = $this->startWorker('administrative-lock', $this->admin->user_id, $this->superAdmin->id);
        $this->assertWaits($worker);
        DB::commit();

        $this->assertSame('refused', $this->resultOf($worker));
        $this->assertSame(1, DB::table('audit_logs')->where('event', 'account.locked')->count());
        $this->assertNotNull($invitation->fresh()->revoked_at);
        $this->assertNotNull($this->admin->user->fresh()->password_reset_required_at);
    }

    /** A super admin belongs to no company, so the lock holds only their account and not the company they invite into. */
    public function test_a_locked_super_admin_cannot_finish_an_invitation(): void
    {
        $other = $this->user();
        PlatformRoleAssignment::query()->forceCreate(['user_id' => $other->id, 'role' => PlatformRole::SuperAdmin]);
        $company = $this->company();

        DB::beginTransaction();
        app(ChangeAccountStatus::class)->lock($other, $this->superAdmin, LockType::Security, 'Suspected theft.', []);
        $worker = $this->startWorker('invite', $company->id, $other->id);
        $this->assertWaits($worker);
        DB::commit();

        $this->assertSame('refused', $this->resultOf($worker));
        $this->assertDatabaseMissing('invitations', ['invited_by' => $other->id]);
    }

    public function test_an_invitation_created_first_is_revoked_too(): void
    {
        DB::beginTransaction();
        $invitation = app(CreateInvitation::class)->handle($this->admin->company, $this->admin->user, 'race-new@example.com', [CompanyRole::Employee]);
        $worker = $this->startWorker('security-lock', $this->admin->user_id, $this->superAdmin->id);
        $this->assertWaits($worker);
        DB::commit();

        $this->assertSame('done', $this->resultOf($worker));
        $this->assertNotNull($invitation->fresh()->revoked_at);
    }

    public function test_no_invitation_is_created_after_the_lock(): void
    {
        DB::beginTransaction();
        $this->lockAccount();
        $worker = $this->startWorker('invite', $this->admin->company_id, $this->admin->user_id);
        $this->assertWaits($worker);
        DB::commit();

        $this->assertSame('refused', $this->resultOf($worker));
        $this->assertDatabaseMissing('invitations', ['invited_by' => $this->admin->user_id]);
    }

    /** The lock does not hold that company, so revoking there would not be safe. The operator confirms again. */
    public function test_an_invitation_that_appears_in_another_company_stops_the_lock(): void
    {
        DB::beginTransaction();
        Company::query()->whereKey($this->admin->company_id)->lockForUpdate()->sole();
        $worker = $this->startWorker('security-lock', $this->admin->user_id, $this->superAdmin->id);
        $this->assertWaits($worker);
        $invitation = $this->invitationElsewhere($this->user());
        DB::commit();

        $this->assertSame('changed', $this->resultOf($worker));
        $this->assertTrue($this->admin->user->fresh()->isActive());
        $this->assertNull($invitation->fresh()->revoked_at);
    }

    /** The reset link was already checked when the lock came. It must not set a password or lift the requirement. */
    public function test_a_reset_that_was_running_during_the_lock_is_refused(): void
    {
        DB::beginTransaction();
        $this->lockAccount();
        $worker = $this->startWorker('reset-password', $this->admin->user_id, $this->admin->user_id);
        $this->assertWaits($worker);
        DB::commit();

        $this->assertSame('refused', $this->resultOf($worker));
        $account = $this->admin->user->fresh();
        $this->assertSame(UserStatus::Locked, $account->status);
        $this->assertNotNull($account->password_reset_required_at);
        $this->assertTrue(Hash::check('password', $account->password));
    }

    private function lockAdministratively(): void
    {
        $this->addSecondAdministrator();
        $this->lockAccount(LockType::Administrative, isEmergency: false);
    }

    private function escalate(): void
    {
        app(ChangeAccountStatus::class)->escalate($this->admin->user, $this->superAdmin, 'Suspected theft.');
    }

    private function escalations(): int
    {
        return DB::table('audit_logs')->where('event', 'account.lock_escalated')->count();
    }

    public function test_an_invitation_accepted_before_an_escalation_stays_accepted(): void
    {
        $this->lockAdministratively();
        $invitation = $this->invitationElsewhere($invited = $this->user());

        DB::beginTransaction();
        app(AcceptInvitation::class)->withAccount($invitation, $invited);
        $worker = $this->startWorker('escalate', $this->admin->user_id, $this->superAdmin->id);
        $this->assertWaits($worker);
        DB::commit();

        $this->assertSame('done', $this->resultOf($worker));
        $this->assertNotNull($invitation->fresh()->accepted_at);
        $this->assertNull($invitation->fresh()->revoked_at);
        $this->assertDatabaseHas('company_memberships', ['company_id' => $invitation->company_id, 'user_id' => $invited->id, 'status' => 'ACTIVE']);
    }

    public function test_an_invitation_revoked_by_an_escalation_cannot_be_accepted(): void
    {
        $this->lockAdministratively();
        $invitation = $this->invitationElsewhere($invited = $this->user());

        DB::beginTransaction();
        $this->escalate();
        $worker = $this->startWorker('accept', $invitation->id, $invited->id);
        $this->assertWaits($worker);
        DB::commit();

        $this->assertSame('refused', $this->resultOf($worker));
        $this->assertNull($invitation->fresh()->accepted_at);
        $this->assertDatabaseMissing('company_memberships', ['company_id' => $invitation->company_id, 'user_id' => $invited->id]);
    }

    /** The unlock may go through afterwards, but the old password no longer opens the account. */
    public function test_an_unlock_waits_for_an_escalation_and_leaves_the_requirement(): void
    {
        $this->lockAdministratively();

        DB::beginTransaction();
        $this->escalate();
        $worker = $this->startWorker('unlock', $this->admin->user_id, $this->superAdmin->id);
        $this->assertWaits($worker);
        DB::commit();

        $this->assertSame('done', $this->resultOf($worker));
        $account = $this->admin->user->fresh();
        $this->assertTrue($account->isActive());
        $this->assertFalse($account->canSignIn());
        $this->assertSame(1, DB::table('audit_logs')->where('event', 'account.unlocked')->where('changes->password_reset_required', true)->count());
    }

    public function test_an_escalation_that_meets_an_unlock_is_refused(): void
    {
        $this->lockAdministratively();
        $invitation = $this->invitationElsewhere($this->user());

        DB::beginTransaction();
        app(ChangeAccountStatus::class)->unlock($this->admin->user, $this->superAdmin);
        $worker = $this->startWorker('escalate', $this->admin->user_id, $this->superAdmin->id);
        $this->assertWaits($worker);
        DB::commit();

        $this->assertSame('refused', $this->resultOf($worker));
        $this->assertSame(0, $this->escalations());
        $this->assertNull($invitation->fresh()->revoked_at);
        $this->assertNull($this->admin->user->fresh()->password_reset_required_at);
    }

    public function test_only_one_of_two_escalations_succeeds(): void
    {
        $this->lockAdministratively();

        DB::beginTransaction();
        $this->escalate();
        $worker = $this->startWorker('escalate', $this->admin->user_id, $this->superAdmin->id);
        $this->assertWaits($worker);
        DB::commit();

        $this->assertSame('refused', $this->resultOf($worker));
        $this->assertSame(1, $this->escalations());
    }

    public function test_a_reset_during_an_escalation_gives_no_access(): void
    {
        $this->lockAdministratively();

        DB::beginTransaction();
        $this->escalate();
        $worker = $this->startWorker('reset-password', $this->admin->user_id, $this->admin->user_id);
        $this->assertWaits($worker);
        DB::commit();

        $this->assertSame('refused', $this->resultOf($worker));
        $account = $this->admin->user->fresh();
        $this->assertSame(UserStatus::Locked, $account->status);
        $this->assertNotNull($account->password_reset_required_at);
        $this->assertTrue(Hash::check('password', $account->password));
    }
}
