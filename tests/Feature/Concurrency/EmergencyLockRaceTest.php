<?php

namespace Tests\Feature\Concurrency;

use App\Actions\Organization\AcceptInvitation;
use App\Actions\Organization\CreateInvitation;
use App\Actions\Platform\ChangeAccountStatus;
use App\Enums\CompanyRole;
use App\Enums\PlatformRole;
use App\Enums\UserStatus;
use App\Models\Company;
use App\Models\CompanyMembership;
use App\Models\Invitation;
use App\Models\PlatformRoleAssignment;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\Concerns\RunsConcurrently;
use Tests\TestCase;

/** An emergency lock that meets another request at the same moment. This process is one side, the worker the other. */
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

    private function lockAccount(): void
    {
        app(ChangeAccountStatus::class)->lock($this->admin->user, $this->superAdmin, 'Suspected theft.', [$this->admin->company->public_id]);
    }

    public function test_an_invitation_accepted_first_stays_accepted(): void
    {
        $invitation = $this->invitationElsewhere($invited = $this->user());

        DB::beginTransaction();
        app(AcceptInvitation::class)->withAccount($invitation, $invited);
        $worker = $this->startWorker('emergency-lock', $this->admin->user_id, $this->superAdmin->id);
        $this->assertWaits($worker);
        DB::commit();

        $this->assertSame('done', $this->resultOf($worker));
        $this->assertNotNull($invitation->fresh()->accepted_at);
        $this->assertNull($invitation->fresh()->revoked_at);
        $this->assertDatabaseHas('company_memberships', ['company_id' => $invitation->company_id, 'user_id' => $invited->id, 'status' => 'ACTIVE']);
        $this->assertFalse($this->admin->user->fresh()->isActive());
    }

    public function test_an_invitation_revoked_first_cannot_be_accepted(): void
    {
        $invitation = $this->invitationElsewhere($invited = $this->user());

        DB::beginTransaction();
        $this->lockAccount();
        $worker = $this->startWorker('accept', $invitation->id, $invited->id);
        $this->assertWaits($worker);
        DB::commit();

        $this->assertSame('refused', $this->resultOf($worker));
        $this->assertNotNull($invitation->fresh()->revoked_at);
        $this->assertNull($invitation->fresh()->accepted_at);
        $this->assertDatabaseMissing('company_memberships', ['company_id' => $invitation->company_id, 'user_id' => $invited->id]);
    }

    public function test_an_invitation_created_first_is_revoked_too(): void
    {
        DB::beginTransaction();
        $invitation = app(CreateInvitation::class)->handle($this->admin->company, $this->admin->user, 'race-new@example.com', [CompanyRole::Employee]);
        $worker = $this->startWorker('emergency-lock', $this->admin->user_id, $this->superAdmin->id);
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
        $worker = $this->startWorker('emergency-lock', $this->admin->user_id, $this->superAdmin->id);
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
}
