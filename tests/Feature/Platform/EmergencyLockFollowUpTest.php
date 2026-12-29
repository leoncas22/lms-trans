<?php

namespace Tests\Feature\Platform;

use App\Actions\Account\ChangeEmail;
use App\Actions\Organization\CreateInvitation;
use App\Actions\Platform\ChangeAccountStatus;
use App\Enums\AuditEvent;
use App\Enums\CompanyRole;
use App\Enums\LockType;
use App\Livewire\Platform\AccountStatus;
use App\Models\AuditLog;
use App\Models\Company;
use App\Models\CompanyMembership;
use App\Models\Invitation;
use App\Models\User;
use App\Notifications\Account\ConfirmNewEmail;
use App\Notifications\Account\ResetPassword;
use App\Queries\Organization\ActiveCompanyAdmins;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Illuminate\Testing\TestResponse;
use Livewire\Livewire;
use Tests\Concerns\BrowsesLikeAPerson;
use Tests\Concerns\CreatesIdentities;
use Tests\TestCase;

/** Decision 15. What each type of lock does to open invitations, and what unlocking asks for afterwards. */
class EmergencyLockFollowUpTest extends TestCase
{
    use BrowsesLikeAPerson, CreatesIdentities, DatabaseTransactions;

    private const REASON = 'The password was found in a leaked list.';

    private const NEW_PASSWORD = 'correct horse battery';

    private User $operator;

    protected function setUp(): void
    {
        parent::setUp();
        Notification::fake();
        $this->operator = $this->superAdmin();
    }

    private function admin(string $company = 'PT Satu', ?User $user = null): CompanyMembership
    {
        return $this->member($this->company($company), CompanyRole::CompanyAdmin, $user);
    }

    private function lock(User $account, LockType $type = LockType::Security): void
    {
        $affected = app(ActiveCompanyAdmins::class)->soleMembershipsOf($account)->map(fn (CompanyMembership $membership) => $membership->company->public_id)->all();
        app(ChangeAccountStatus::class)->lock($account, $this->operator, $type, self::REASON, $affected);
    }

    private function lockAndUnlock(User $account, LockType $type = LockType::Security): User
    {
        $this->lock($account, $type);
        app(ChangeAccountStatus::class)->unlock($account, $this->operator);

        return $account->fresh();
    }

    private function invitation(Company $company, User $inviter): Invitation
    {
        return Invitation::factory()->for($company)->withRoles(CompanyRole::Employee)->create(['invited_by' => $inviter->id]);
    }

    private function resetPassword(User $user, string $password = self::NEW_PASSWORD, ?string $token = null): TestResponse
    {
        return $this->browse('POST', route('password.update'), [
            'token' => $token ?? Password::createToken($user), 'email' => $user->email,
            'password' => $password, 'password_confirmation' => $password,
        ]);
    }

    public function test_open_invitations_of_the_account_are_revoked_in_every_company(): void
    {
        $admin = $this->admin();
        $shared = $this->company('PT Berdua');
        $this->member($shared, CompanyRole::CompanyAdmin, $admin->user);
        $this->member($shared, CompanyRole::CompanyAdmin);
        $formerly = $this->company('PT Lama');
        $archived = Company::factory()->create(['status' => 'ARCHIVED']);
        $invitations = collect([$admin->company, $shared, $formerly, $archived])->map(fn (Company $company) => $this->invitation($company, $admin->user));
        $expired = Invitation::factory()->for($shared)->expired()->withRoles(CompanyRole::Employee)->create(['invited_by' => $admin->user_id]);

        $this->lock($admin->user);

        foreach ([...$invitations, $expired] as $invitation) {
            $this->assertDatabaseHas('invitations', ['id' => $invitation->id, 'revoked_by' => $this->operator->id, 'accepted_at' => null]);
            $entry = AuditLog::query()->where('event', AuditEvent::InvitationRevoked)->where('subject_id', $invitation->id)->sole();
            $this->assertSame([$invitation->company_id, $this->operator->id, null], [$entry->company_id, $entry->actor_id, $entry->changes]);
        }
        $this->assertSame(5, AuditLog::query()->where('event', AuditEvent::InvitationRevoked)->count());
    }

    public function test_accepted_revoked_and_other_peoples_invitations_stay_as_they_were(): void
    {
        $admin = $this->admin();
        $colleague = $this->member($admin->company, CompanyRole::Trainer);
        $accepted = $this->invitation($admin->company, $admin->user);
        $accepted->forceFill(['accepted_at' => now(), 'accepted_by' => $colleague->user_id])->save();
        $revoked = Invitation::factory()->for($admin->company)->revoked()->create(['invited_by' => $admin->user_id]);
        $foreign = $this->invitation($admin->company, $this->operator);
        $rows = fn () => [
            DB::table('invitations')->whereIn('id', [$accepted->id, $revoked->id, $foreign->id])->orderBy('id')->get()->toArray(),
            DB::table('company_memberships')->orderBy('id')->get()->toArray(),
            DB::table('company_membership_roles')->orderBy('id')->get()->toArray(),
        ];
        $before = $rows();

        $this->lock($admin->user);

        $this->assertEquals($before, $rows());
        $this->assertDatabaseMissing('audit_logs', ['event' => AuditEvent::InvitationRevoked->value]);
    }

    public function test_a_revoked_link_no_longer_works_and_unlocking_does_not_bring_it_back(): void
    {
        $admin = $this->admin();
        Invitation::factory()->for($admin->company)->withRoles(CompanyRole::Employee)->withToken('sent-link')->create(['invited_by' => $admin->user_id]);

        $this->lockAndUnlock($admin->user);

        $this->get(route('invitations.open', 'sent-link'));
        $this->get(route('invitation.show'))->assertSee(__('invitations.accept.states.REVOKED.title'));
        $this->post(route('invitation.register'), ['name' => 'Someone', 'password' => self::NEW_PASSWORD, 'password_confirmation' => self::NEW_PASSWORD])->assertSessionHasErrors('invitation');
    }

    /** The account works in both companies. The revocation entry of one must not mention the other. */
    public function test_a_company_sees_only_its_own_revocation(): void
    {
        $admin = $this->admin('PT Satu');
        $other = $this->admin('PT Dua', $admin->user);
        $mine = $this->invitation($admin->company, $admin->user);
        $theirs = $this->invitation($other->company, $admin->user);
        $this->lock($admin->user);

        $replacement = $this->member($admin->company, CompanyRole::CompanyAdmin);

        $this->workIn($replacement)->get(route('company.audit.index', $admin->company))->assertOk()
            ->assertSee([AuditEvent::InvitationRevoked->label(), $mine->email])->assertDontSee([$theirs->email, 'PT Dua', self::REASON]);
    }

    public function test_an_administrative_lock_revokes_nothing_and_asks_for_no_new_password(): void
    {
        $admin = $this->admin();
        $this->member($admin->company, CompanyRole::CompanyAdmin);
        $invitation = $this->invitation($admin->company, $admin->user);

        $user = $this->lockAndUnlock($admin->user, LockType::Administrative);

        $this->assertNull($invitation->fresh()->revoked_at);
        $this->assertSame(['ADMINISTRATIVE', 'STANDARD', 0, false], $this->lockRecord());
        $this->signIn($user)->assertRedirect(route('two-factor.login'));
        $this->assertTrue($user->canSignIn());
        $this->assertNull(AuditLog::query()->where('event', AuditEvent::AccountUnlocked)->sole()->changes);
    }

    /**
     * @return list<mixed>
     */
    private function lockRecord(): array
    {
        $changes = AuditLog::query()->where('event', AuditEvent::AccountLocked)->sole()->changes;

        return [$changes['type'], $changes['classification'], $changes['invitations_revoked'], $changes['password_reset_required']];
    }

    public function test_a_security_lock_does_both_when_no_company_loses_its_last_administrator(): void
    {
        $this->useRealSessions();
        $admin = $this->admin();
        $this->member($admin->company, CompanyRole::CompanyAdmin);
        $invitations = [$this->invitation($admin->company, $admin->user), $this->invitation($this->company('PT Lain'), $admin->user)];

        $user = $this->lockAndUnlock($admin->user);

        foreach ($invitations as $invitation) {
            $this->assertNotNull($invitation->fresh()->revoked_at);
            $this->assertDatabaseHas('audit_logs', ['event' => AuditEvent::InvitationRevoked->value, 'subject_id' => $invitation->id, 'company_id' => $invitation->company_id]);
        }
        $this->assertSame(['SECURITY', 'STANDARD', 2, true], $this->lockRecord());
        $this->assertDatabaseMissing('audit_logs', ['event' => AuditEvent::LastAdministratorLocked->value]);
        $this->signIn($user)->assertSessionHasErrors(['email' => __('auth.failed')]);
    }

    public function test_an_emergency_lock_is_a_security_lock_whatever_was_chosen(): void
    {
        $admin = $this->admin();
        $invitation = $this->invitation($admin->company, $admin->user);

        $user = $this->lockAndUnlock($admin->user, LockType::Administrative);

        $this->assertNotNull($invitation->fresh()->revoked_at);
        $this->assertFalse($user->canSignIn());
        $this->assertSame(['SECURITY', 'EMERGENCY', 1, true], $this->lockRecord());
    }

    public function test_an_administrative_lock_does_not_lift_an_earlier_requirement(): void
    {
        $user = $this->lockAndUnlock(User::factory()->create());

        $this->assertFalse($this->lockAndUnlock($user, LockType::Administrative)->canSignIn());
    }

    public function test_invitations_of_a_locked_super_admin_are_revoked(): void
    {
        $other = $this->superAdmin();
        $invitation = $this->invitation($this->company(), $other);

        $this->lock($other);

        $this->assertNotNull($invitation->fresh()->revoked_at);
    }

    public function test_the_type_must_be_chosen(): void
    {
        $user = User::factory()->create();
        $this->actingAs($this->operator);
        $page = Livewire::test(AccountStatus::class)->set('email', $user->email)->call('find')->call('review')->assertSet('type', '')
            ->set('reason', self::REASON)->set('acknowledged', true);

        foreach (['', 'EMERGENCY'] as $type) {
            $page->set('type', $type)->call('proceed')->assertHasErrors('type')->call('lock');
        }
        $this->assertTrue($user->fresh()->isActive());

        $page->set('type', 'SECURITY')->assertSee(__('platform.accounts.type_effects')['SECURITY'])->call('proceed')->assertHasNoErrors()->call('lock')
            ->assertSee(__('platform.accounts.types')['SECURITY']);
        $this->assertSame(['SECURITY', 'STANDARD', 0, true], $this->lockRecord());
    }

    public function test_changing_the_type_after_confirming_starts_again(): void
    {
        $user = User::factory()->create();
        $this->actingAs($this->operator);
        $page = Livewire::test(AccountStatus::class)->set('email', $user->email)->call('find')->call('review')
            ->set('type', 'SECURITY')->set('reason', self::REASON)->set('acknowledged', true)->call('proceed')->assertSet('step', 'confirm');

        $page->set('type', 'unknown')->assertOk()->assertSet('step', 'reason')->call('lock');

        $this->assertTrue($user->fresh()->isActive());
    }

    public function test_a_lock_that_is_refused_revokes_nothing(): void
    {
        $admin = $this->admin();
        $invitation = $this->invitation($admin->company, $admin->user);
        $outsider = $this->admin('PT Dua')->user;

        try {
            app(ChangeAccountStatus::class)->lock($admin->user, $outsider, LockType::Security, self::REASON, [$admin->company->public_id]);
            $this->fail('Only a super admin may lock an account.');
        } catch (AuthorizationException) {
        }

        $this->assertNull($invitation->fresh()->revoked_at);
        $this->assertTrue($admin->user->fresh()->canSignIn());
    }

    public function test_a_locked_account_cannot_create_an_invitation_with_a_request_that_was_already_running(): void
    {
        $admin = $this->admin();
        $asLoadedBefore = User::query()->findOrFail($admin->user_id);
        $this->lock($admin->user);

        $this->expectException(AuthorizationException::class);

        app(CreateInvitation::class)->handle($admin->company, $asLoadedBefore, 'new@example.com', [CompanyRole::Employee]);
    }

    public function test_the_old_password_gives_no_access_after_unlocking(): void
    {
        $this->useRealSessions();
        $user = $this->lockAndUnlock($this->admin()->user);

        $this->assertTrue($user->isActive());
        $this->signIn($user)->assertSessionHasErrors(['email' => __('auth.failed')]);
        $this->browse('GET', route('home'))->assertRedirect(route('login'));

        $this->assertSame(['account' => 'password_reset_required'], AuditLog::query()->where('event', AuditEvent::LoginFailed)->sole()->changes);
        $this->assertSame(['password_reset_required' => true], AuditLog::query()->where('event', AuditEvent::AccountUnlocked)->sole()->changes);
    }

    /** Someone gave the right password before the lock and waits at the second step until after the unlock. */
    public function test_a_second_step_that_began_before_the_lock_cannot_be_finished(): void
    {
        $this->useRealSessions();
        $user = $this->admin()->user;
        $this->signIn($user)->assertRedirect(route('two-factor.login'));

        $this->lockAndUnlock($user);

        $this->browse('POST', route('two-factor.login.store'), ['code' => $this->codeFor($user)])->assertRedirect(route('login'));
        $this->browse('GET', route('home'))->assertRedirect(route('login'));
        $this->assertDatabaseMissing('audit_logs', ['event' => AuditEvent::LoginSucceeded->value]);
    }

    public function test_a_session_that_appears_after_unlocking_is_not_accepted(): void
    {
        $this->useRealSessions();
        $user = User::factory()->create();
        $this->signIn($user);
        $this->browse('GET', route('account.profile'))->assertOk();

        $user->forceFill(['password_reset_required_at' => now()])->save();

        $this->browse('GET', route('account.profile'))->assertRedirect(route('login'));
    }

    public function test_a_reset_through_the_normal_link_restores_access_and_still_asks_for_the_second_factor(): void
    {
        $this->useRealSessions();
        $user = $this->lockAndUnlock($this->admin()->user);
        $this->browse('POST', route('password.email'), ['email' => $user->email]);
        $token = null;
        Notification::assertSentTo($user, ResetPassword::class, function (ResetPassword $notice) use (&$token) {
            $token = basename(parse_url($notice->url, PHP_URL_PATH));

            return true;
        });

        $this->resetPassword($user, token: $token)->assertRedirect(route('login'))->assertSessionHasNoErrors();

        $this->assertNull($user->fresh()->password_reset_required_at);
        $this->assertDatabaseHas('audit_logs', ['event' => AuditEvent::PasswordReset->value, 'subject_id' => $user->id]);
        $this->browse('GET', route('home'))->assertRedirect(route('login'));
        $this->signIn($user)->assertSessionHasErrors('email');
        $this->signIn($user, self::NEW_PASSWORD)->assertRedirect(route('two-factor.login'));
        $this->browse('GET', route('home'))->assertRedirect(route('login'));
        $this->browse('POST', route('two-factor.login.store'), ['code' => $this->codeFor($user)])->assertSessionHasNoErrors();
        $this->browse('GET', route('account.profile'))->assertOk();
    }

    public function test_the_old_password_cannot_be_chosen_again(): void
    {
        $user = $this->lockAndUnlock($this->admin()->user);
        $user->forceFill(['password' => self::NEW_PASSWORD])->save();

        $this->resetPassword($user)->assertSessionHasErrors(['password' => __('auth.reset.not_the_old_one')]);

        $this->assertNotNull($user->fresh()->password_reset_required_at);
    }

    public function test_a_locked_account_cannot_reset_its_password(): void
    {
        $user = $this->admin()->user;
        $token = Password::createToken($user);
        $this->lock($user);

        $this->resetPassword($user, token: $token)->assertSessionHasErrors('email');
        $this->resetPassword($user)->assertSessionHasErrors('email');

        $this->assertTrue(Hash::check('password', $user->fresh()->password));
        $this->assertNotNull($user->fresh()->password_reset_required_at);
    }

    public function test_an_address_change_cannot_be_finished_while_a_reset_is_required(): void
    {
        $user = $this->admin()->user;
        $user->forceFill(['pending_email' => 'thief@example.com'])->save();
        $asLoadedBefore = $user->fresh();
        $this->lockAndUnlock($user);

        $this->assertFalse(app(ChangeEmail::class)->confirm($asLoadedBefore, ConfirmNewEmail::hashFor($asLoadedBefore), 'session'));

        $this->assertNotSame('thief@example.com', $user->fresh()->email);
    }

    public function test_an_administrator_who_must_still_reset_does_not_count_as_active(): void
    {
        $admin = $this->admin();
        $this->lockAndUnlock($admin->user);
        $this->assertFalse(app(ActiveCompanyAdmins::class)->exist($admin->company_id));

        $this->resetPassword($admin->user->fresh())->assertSessionHasNoErrors();

        $this->assertTrue(app(ActiveCompanyAdmins::class)->exist($admin->company_id));
    }

    public function test_a_second_lock_does_not_lift_the_requirement(): void
    {
        $user = $this->lockAndUnlock($this->admin()->user);

        $user = $this->lockAndUnlock($user);

        $this->assertFalse($user->canSignIn());
        $this->assertSame([['password_reset_required' => true], ['password_reset_required' => true]], AuditLog::query()->where('event', AuditEvent::AccountUnlocked)->pluck('changes')->all());
    }

    public function test_the_page_explains_both_effects(): void
    {
        $admin = $this->admin();
        $this->actingAs($this->operator);

        Livewire::test(AccountStatus::class)->set('email', $admin->user->email)->call('find')->call('review')
            ->assertSee([__('platform.accounts.always_security'), __('platform.accounts.type_effects')['SECURITY']])->assertDontSee(__('platform.accounts.type_choose'))
            ->set('reason', self::REASON)->set('acknowledged', true)->call('proceed')->call('lock')->assertHasNoErrors()
            ->call('unlock')->assertSee([__('platform.accounts.unlocked_reset'), __('platform.accounts.reset_required')]);

        $standard = $this->member($this->company('PT Dua'));
        Livewire::test(AccountStatus::class)->set('email', $standard->user->email)->call('find')->call('review')
            ->assertSee(__('platform.accounts.type_choose'))->assertDontSee(__('platform.accounts.always_security'))
            ->set('type', 'ADMINISTRATIVE')->assertSee(__('platform.accounts.type_effects')['ADMINISTRATIVE']);
    }
}
