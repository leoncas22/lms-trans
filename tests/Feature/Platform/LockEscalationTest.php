<?php

namespace Tests\Feature\Platform;

use App\Actions\Platform\ChangeAccountStatus;
use App\Enums\AuditEvent;
use App\Enums\CompanyRole;
use App\Enums\LockType;
use App\Enums\UserStatus;
use App\Livewire\Platform\AccountStatus;
use App\Models\AuditLog;
use App\Models\Company;
use App\Models\CompanyMembership;
use App\Models\Invitation;
use App\Models\User;
use App\Queries\Platform\AccountLocks;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Concerns\BrowsesLikeAPerson;
use Tests\Concerns\CreatesIdentities;
use Tests\TestCase;

/** Decision 15. An administrative lock that turns out to be a security matter, without unlocking the account. */
class LockEscalationTest extends TestCase
{
    use BrowsesLikeAPerson, CreatesIdentities, DatabaseTransactions;

    private const REASON = 'The password was found in a leaked list.';

    private const NEW_PASSWORD = 'correct horse battery';

    private User $operator;

    private CompanyMembership $admin;

    protected function setUp(): void
    {
        parent::setUp();
        Notification::fake();
        $this->operator = $this->superAdmin();
        $this->admin = $this->member($this->company('PT Satu'), CompanyRole::CompanyAdmin);
        $this->member($this->admin->company, CompanyRole::CompanyAdmin);
    }

    /**
     * @param  list<string>  $affected
     */
    private function lock(LockType $type = LockType::Administrative, array $affected = []): void
    {
        app(ChangeAccountStatus::class)->lock($this->admin->user, $this->operator, $type, 'On leave until further notice.', $affected);
    }

    private function escalate(?User $actor = null, string $reason = self::REASON): void
    {
        app(ChangeAccountStatus::class)->escalate($this->admin->user, $actor ?? $this->operator, $reason);
    }

    private function invitation(Company $company): Invitation
    {
        return Invitation::factory()->for($company)->withRoles(CompanyRole::Employee)->create(['invited_by' => $this->admin->user_id]);
    }

    private function assertNotEscalated(): void
    {
        $this->assertDatabaseMissing('audit_logs', ['event' => AuditEvent::AccountLockEscalated->value]);
    }

    public function test_escalating_revokes_invitations_everywhere_and_requires_a_new_password(): void
    {
        $user = $this->admin->user;
        $open = [$this->invitation($this->admin->company), $this->invitation($this->company('PT Dua'))];
        $accepted = $this->invitation($this->admin->company);
        $accepted->forceFill(['accepted_at' => now(), 'accepted_by' => User::factory()->create()->id])->save();
        $this->lock();
        $untouched = fn () => [
            DB::table('company_memberships')->orderBy('id')->get()->toArray(),
            DB::table('company_membership_roles')->orderBy('id')->get()->toArray(),
            DB::table('invitations')->where('id', $accepted->id)->get()->toArray(),
            $user->fresh()->only(['password', 'two_factor_secret', 'two_factor_recovery_codes', 'two_factor_confirmed_at', 'email']),
        ];
        $before = $untouched();
        DB::table('sessions')->insert(['id' => 'late', 'user_id' => $user->id, 'payload' => '', 'last_activity' => now()->unix()]);
        DB::table('password_reset_tokens')->insert(['email' => $user->email, 'token' => 'hashed', 'created_at' => now()]);

        $this->escalate();

        $this->assertEquals($before, $untouched());
        $this->assertSame(UserStatus::Locked, $user->fresh()->status);
        $this->assertNotNull($user->fresh()->password_reset_required_at);
        $this->assertDatabaseMissing('sessions', ['user_id' => $user->id]);
        $this->assertDatabaseMissing('password_reset_tokens', ['email' => $user->email]);

        $entry = AuditLog::query()->where('event', AuditEvent::AccountLockEscalated)->sole();
        $this->assertSame([$this->operator->id, null, $user->id], [$entry->actor_id, $entry->company_id, $entry->subject_id]);
        $this->assertSame([
            'reason' => self::REASON,
            'type' => ['before' => 'ADMINISTRATIVE', 'after' => 'SECURITY'],
            'invitations_revoked' => 2,
            'password_reset_required' => true,
        ], $entry->changes);
        foreach ($open as $invitation) {
            $this->assertNotNull($invitation->fresh()->revoked_at);
            $revocation = AuditLog::query()->where('event', AuditEvent::InvitationRevoked)->where('subject_id', $invitation->id)->sole();
            $this->assertSame([$invitation->company_id, $this->operator->id, null], [$revocation->company_id, $revocation->actor_id, $revocation->changes]);
        }
    }

    public function test_the_account_gets_back_in_only_after_unlocking_and_a_reset(): void
    {
        $this->useRealSessions();
        $user = $this->admin->user;
        $this->lock();
        $token = Password::createToken($user);
        $this->signIn($user)->assertSessionHasErrors('email');

        $this->escalate();
        $this->signIn($user)->assertSessionHasErrors('email');
        app(ChangeAccountStatus::class)->unlock($user, $this->operator);

        $this->signIn($user)->assertSessionHasErrors(['email' => __('auth.failed')]);
        $reset = fn (string $token) => $this->browse('POST', route('password.update'), ['token' => $token, 'email' => $user->email, 'password' => self::NEW_PASSWORD, 'password_confirmation' => self::NEW_PASSWORD]);
        $reset($token)->assertSessionHasErrors('email');
        $reset(Password::createToken($user->fresh()))->assertSessionHasNoErrors();
        $this->signIn($user, self::NEW_PASSWORD)->assertRedirect(route('two-factor.login'));
        $this->browse('GET', route('home'))->assertRedirect(route('login'));
    }

    public function test_a_security_lock_can_be_neither_escalated_nor_downgraded(): void
    {
        $this->lock(LockType::Security);

        try {
            $this->escalate();
            $this->fail('It already is a security lock.');
        } catch (ValidationException) {
        }
        try {
            $this->lock(LockType::Administrative);
            $this->fail('A locked account cannot be locked again as another type.');
        } catch (AuthorizationException) {
        }

        $this->assertNotEscalated();
        $this->assertSame(LockType::Security, app(AccountLocks::class)->typeOf($this->admin->user));
        $this->assertNotNull($this->admin->user->fresh()->password_reset_required_at);
    }

    public function test_an_emergency_lock_stays_a_security_lock(): void
    {
        $sole = $this->member($this->company('PT Tunggal'), CompanyRole::CompanyAdmin, $this->admin->user);
        $this->lock(LockType::Administrative, [$sole->company->public_id]);
        $this->assertSame(LockType::Security, app(AccountLocks::class)->typeOf($this->admin->user));

        $this->expectException(ValidationException::class);

        $this->escalate();
    }

    public function test_escalating_twice_is_refused(): void
    {
        $this->lock();
        $this->escalate();

        try {
            $this->escalate();
            $this->fail('The second escalation must be refused.');
        } catch (ValidationException) {
        }

        $this->assertSame(1, AuditLog::query()->where('event', AuditEvent::AccountLockEscalated)->count());
    }

    /** The escalation of an earlier lock says nothing about the current one. */
    public function test_a_later_administrative_lock_can_be_escalated_again(): void
    {
        $this->lock();
        $this->escalate();
        app(ChangeAccountStatus::class)->unlock($this->admin->user, $this->operator);
        $this->lock();
        $this->assertSame(LockType::Administrative, app(AccountLocks::class)->typeOf($this->admin->user));

        $this->escalate();

        $this->assertSame(LockType::Security, app(AccountLocks::class)->typeOf($this->admin->user));
    }

    public function test_a_lock_from_before_the_types_can_be_escalated(): void
    {
        $this->admin->user->forceFill(['status' => UserStatus::Locked])->save();

        $this->escalate();

        $this->assertSame(['before' => null, 'after' => 'SECURITY'], AuditLog::query()->where('event', AuditEvent::AccountLockEscalated)->sole()->changes['type']);
    }

    public function test_an_account_that_is_not_locked_cannot_be_escalated(): void
    {
        $this->expectException(AuthorizationException::class);

        $this->escalate();
    }

    /**
     * @return array<string, array{string}>
     */
    public static function poorReasons(): array
    {
        return ['missing' => [''], 'only spaces' => ['             '], 'too short' => ['stolen'], 'too long' => [str_repeat('a', 1001)]];
    }

    #[DataProvider('poorReasons')]
    public function test_the_action_requires_a_meaningful_reason(string $reason): void
    {
        $this->lock();

        try {
            $this->escalate(reason: $reason);
            $this->fail('The reason must be refused.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('reason', $exception->errors());
        }

        $this->assertNotEscalated();
        $this->assertNull($this->admin->user->fresh()->password_reset_required_at);
    }

    public function test_nobody_but_an_active_super_admin_can_escalate(): void
    {
        $invitation = $this->invitation($this->admin->company);
        $this->lock();
        $former = $this->superAdmin();
        $former->platformRoleAssignments()->update(['revoked_at' => now()]);
        $locked = $this->superAdmin();
        $locked->forceFill(['status' => UserStatus::Locked])->save();
        $mustReset = $this->superAdmin();
        $mustReset->forceFill(['password_reset_required_at' => now()])->save();
        $companyAdmin = $this->member($this->admin->company, CompanyRole::CompanyAdmin)->user;
        $employee = $this->member($this->admin->company)->user;

        foreach ([$former, $locked, $mustReset, $companyAdmin, $employee, $this->admin->user] as $actor) {
            try {
                $this->escalate($actor);
                $this->fail('Only an active super admin may escalate.');
            } catch (AuthorizationException) {
            }
        }

        $this->assertNotEscalated();
        $this->assertNull($invitation->fresh()->revoked_at);
    }

    public function test_the_page_escalates_after_a_reason_and_a_confirmation(): void
    {
        $this->lock();
        $this->actingAs($this->operator);
        $page = Livewire::test(AccountStatus::class)->set('email', $this->admin->user->email)->call('find')
            ->assertSee(__('platform.accounts.escalate'))
            ->call('escalate')->call('reviewEscalation')->assertSee(__('platform.accounts.type_effects')['SECURITY']);
        $this->assertNotEscalated();

        $page->set('reason', 'short')->call('escalate')->assertHasErrors(['reason', 'acknowledged']);
        $this->assertNotEscalated();

        $page->set('reason', self::REASON)->set('acknowledged', true)->call('escalate')->assertHasNoErrors()
            ->assertSee([__('platform.accounts.escalated'), self::REASON, $this->operator->name])
            ->assertDontSeeHtml('wire:click="reviewEscalation"');
        $this->assertSame(LockType::Security, app(AccountLocks::class)->typeOf($this->admin->user));
    }

    public function test_the_page_offers_no_escalation_of_a_security_lock(): void
    {
        $this->lock(LockType::Security);
        $this->actingAs($this->operator);

        Livewire::test(AccountStatus::class)->set('email', $this->admin->user->email)->call('find')
            ->assertDontSeeHtml('wire:click="reviewEscalation"')
            ->call('reviewEscalation')->assertSet('step', null)
            ->set('type', 'ADMINISTRATIVE')->set('reason', self::REASON)->set('acknowledged', true)->call('escalate')->assertOk();

        $this->assertNotEscalated();
    }

    /** Someone else escalated while the form was open. */
    public function test_the_page_explains_when_the_lock_already_changed(): void
    {
        $this->lock();
        $this->actingAs($this->operator);
        $page = Livewire::test(AccountStatus::class)->set('email', $this->admin->user->email)->call('find')->call('reviewEscalation');
        $this->escalate($this->superAdmin());

        $page->set('reason', self::REASON)->set('acknowledged', true)->call('escalate')->assertOk()->assertSee(__('platform.accounts.already_security'));

        $this->assertSame(1, AuditLog::query()->where('event', AuditEvent::AccountLockEscalated)->count());
    }

    public function test_the_page_refuses_to_escalate_an_unlocked_account(): void
    {
        $this->actingAs($this->operator);

        Livewire::test(AccountStatus::class)->set('email', $this->admin->user->email)->call('find')->call('reviewEscalation')->assertForbidden();
    }
}
