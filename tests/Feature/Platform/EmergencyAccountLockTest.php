<?php

namespace Tests\Feature\Platform;

use App\Actions\Platform\AffectedCompaniesChanged;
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
use App\Notifications\Organization\InvitationLink;
use App\Notifications\Platform\AdministratorLockedNotice;
use App\Queries\Organization\ActiveCompanyAdmins;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Concerns\BrowsesLikeAPerson;
use Tests\Concerns\CreatesIdentities;
use Tests\TestCase;

/** Decision 14. Containing a stolen account comes before keeping a company administered. */
class EmergencyAccountLockTest extends TestCase
{
    use BrowsesLikeAPerson, CreatesIdentities, DatabaseTransactions;

    private const REASON = 'The password was found in a leaked list.';

    private User $operator;

    protected function setUp(): void
    {
        parent::setUp();
        Notification::fake();
        $this->operator = $this->superAdmin();
    }

    /** Finds the account and opens the first step, as the person at the screen does. */
    private function startLocking(User $account): Testable
    {
        $this->actingAs($this->operator);

        return Livewire::test(AccountStatus::class)->set('email', $account->email)->call('find')->call('review');
    }

    private function lockThroughThePage(User $account): Testable
    {
        return $this->startLocking($account)
            ->set('type', 'ADMINISTRATIVE')->set('reason', self::REASON)->set('acknowledged', true)->call('proceed')->assertHasNoErrors()
            ->call('lock')->assertHasNoErrors();
    }

    private function onlyAdminOf(Company $company, ?User $user = null): CompanyMembership
    {
        return $this->member($company, CompanyRole::CompanyAdmin, $user);
    }

    private function lockEntry(User $account): AuditLog
    {
        return AuditLog::query()->where('event', AuditEvent::AccountLocked)->where('subject_id', $account->id)->sole();
    }

    public function test_locking_an_employee_affects_no_company(): void
    {
        $employee = $this->member($this->company('PT Tenang'));
        $this->onlyAdminOf($employee->company);

        $this->startLocking($employee->user)->assertSee(__('platform.accounts.none_affected'))->assertDontSee('PT Tenang');
        $this->lockThroughThePage($employee->user);

        $this->assertSame(UserStatus::Locked, $employee->user->fresh()->status);
        $this->assertSame(['reason' => self::REASON, 'type' => 'ADMINISTRATIVE', 'classification' => 'STANDARD', 'companies' => [], 'invitations_revoked' => 0, 'password_reset_required' => false], $this->lockEntry($employee->user)->changes);
        Notification::assertNothingSent();
    }

    public function test_locking_one_of_two_administrators_affects_no_company(): void
    {
        $first = $this->onlyAdminOf($this->company());
        $this->onlyAdminOf($first->company);

        $this->lockThroughThePage($first->user);

        $this->assertSame('STANDARD', $this->lockEntry($first->user)->changes['classification']);
        $this->assertDatabaseMissing('audit_logs', ['event' => AuditEvent::LastAdministratorLocked->value]);
        Notification::assertNothingSent();
    }

    public function test_colleagues_who_cannot_act_do_not_count_as_administrators(): void
    {
        $admin = $this->onlyAdminOf($this->company('PT Terdampak'));
        $locked = $this->onlyAdminOf($admin->company);
        $locked->user->forceFill(['status' => UserStatus::Locked])->save();
        $this->onlyAdminOf($admin->company)->forceFill(['expires_at' => now()->subDay()])->save();

        $this->startLocking($admin->user)->assertSee('PT Terdampak');
    }

    public function test_the_last_administrator_can_be_locked_and_the_company_is_marked(): void
    {
        $company = $this->company('PT Terdampak');
        $admin = $this->onlyAdminOf($company);

        $this->lockThroughThePage($admin->user)
            ->assertSee(self::REASON)->assertSee('PT Terdampak')
            ->assertSee(__('platform.companies.administrators.missing'))
            ->assertSee(route('platform.companies.administrators.index', $company));

        $this->assertSame(UserStatus::Locked, $admin->user->fresh()->status);
        $this->assertFalse(app(ActiveCompanyAdmins::class)->exist($company->id));
        $this->get(route('platform.home'))->assertSee('PT Terdampak');
        $this->get(route('platform.companies.index'))->assertSee(__('platform.companies.administrators.missing'));
        $this->get(route('platform.companies.show', $company))->assertSee(__('platform.companies.no_admin'))->assertSee(AuditEvent::LastAdministratorLocked->label());
    }

    public function test_the_warning_names_every_affected_company_and_no_other(): void
    {
        $admin = $this->onlyAdminOf($this->company('PT Satu'));
        $this->onlyAdminOf($this->company('PT Dua'), $admin->user);
        $suspended = Company::factory()->suspended()->create(['name' => 'PT Tiga']);
        $this->onlyAdminOf($suspended, $admin->user);
        $shared = $this->company('PT Berdua');
        $this->onlyAdminOf($shared, $admin->user);
        $this->onlyAdminOf($shared);
        $this->member($this->company('PT Karyawan'), CompanyRole::Employee, $admin->user);

        $page = $this->startLocking($admin->user);
        foreach ([1, 2] as $step) {
            $page->assertSee(['PT Satu', 'PT Dua', 'PT Tiga', __('platform.accounts.affected_warning')])->assertDontSee(['PT Berdua', 'PT Karyawan']);
            $page->set('reason', self::REASON)->set('acknowledged', true)->call('proceed');
        }
    }

    /**
     * @return array<string, array{string}>
     */
    public static function poorReasons(): array
    {
        return ['missing' => [''], 'only spaces' => ['             '], 'too short' => ['stolen'], 'too long' => [str_repeat('a', 1001)]];
    }

    #[DataProvider('poorReasons')]
    public function test_a_reason_is_required(string $reason): void
    {
        $admin = $this->onlyAdminOf($this->company());

        $this->startLocking($admin->user)->set('reason', $reason)->set('acknowledged', true)
            ->call('proceed')->assertHasErrors('reason')
            ->call('lock');

        $this->assertTrue($admin->user->fresh()->isActive());
    }

    public function test_the_action_itself_refuses_an_empty_reason(): void
    {
        $user = User::factory()->create();

        $this->expectException(ValidationException::class);

        app(ChangeAccountStatus::class)->lock($user, $this->operator, LockType::Security, '  ', []);
    }

    public function test_both_confirmations_are_required(): void
    {
        $admin = $this->onlyAdminOf($this->company());

        $page = $this->startLocking($admin->user)->set('reason', self::REASON);
        $page->call('proceed')->assertHasErrors('acknowledged');
        $page->set('acknowledged', true)->call('lock');
        $this->assertTrue($admin->user->fresh()->isActive(), 'The first step alone must not lock.');

        $page->set('acknowledged', true)->call('proceed')->assertHasNoErrors()->set('acknowledged', false)->call('lock')->assertHasErrors('acknowledged');
        $this->assertTrue($admin->user->fresh()->isActive());
        $this->assertDatabaseMissing('audit_logs', ['event' => AuditEvent::AccountLocked->value]);
    }

    public function test_a_company_that_became_affected_after_the_warning_needs_a_new_confirmation(): void
    {
        $first = $this->onlyAdminOf($this->company('PT Berubah'));
        $second = $this->onlyAdminOf($first->company);
        $page = $this->startLocking($first->user)->assertDontSee('PT Berubah')
            ->set('type', 'ADMINISTRATIVE')->set('reason', self::REASON)->set('acknowledged', true)->call('proceed');

        $second->user->forceFill(['status' => UserStatus::Locked])->save();
        $page->call('lock')->assertSee(__('platform.accounts.list_changed'))->assertSee('PT Berubah')->assertSet('acknowledged', false)->assertSet('reason', self::REASON);
        $this->assertTrue($first->user->fresh()->isActive());

        $page->set('acknowledged', true)->call('proceed')->call('lock')->assertHasNoErrors();
        $this->assertFalse($first->user->fresh()->isActive());
    }

    public function test_the_action_refuses_a_list_that_is_not_current(): void
    {
        $admin = $this->onlyAdminOf($this->company());

        $this->expectException(AffectedCompaniesChanged::class);

        app(ChangeAccountStatus::class)->lock($admin->user, $this->operator, LockType::Administrative, self::REASON, []);
    }

    public function test_sessions_end_and_nobody_can_sign_in_again(): void
    {
        $this->useRealSessions();
        $user = User::factory()->create();
        DB::table('password_reset_tokens')->insert(['email' => $user->email, 'token' => 'hashed', 'created_at' => now()]);
        $user->forceFill(['remember_token' => 'remembered'])->save();
        $this->signIn($user);
        $browser = $this->openAnotherBrowser();
        $this->signIn($user);
        $this->assertDatabaseCount('sessions', 2);

        app(ChangeAccountStatus::class)->lock($user, $this->operator, LockType::Administrative, self::REASON, []);

        $this->assertDatabaseMissing('sessions', ['user_id' => $user->id]);
        $this->assertDatabaseMissing('password_reset_tokens', ['email' => $user->email]);
        $this->assertNull($user->fresh()->remember_token);
        $this->browse('GET', route('home'))->assertRedirect(route('login'));
        $this->returnToBrowser($browser);
        $this->browse('GET', route('home'))->assertRedirect(route('login'));
        $this->signIn($user)->assertSessionHasErrors('email');
        $this->browse('GET', route('home'))->assertRedirect(route('login'));
    }

    /** A sign-in that was still running when the account was locked may have written its session afterwards. */
    public function test_unlocking_does_not_bring_a_late_session_back(): void
    {
        $user = User::factory()->create();
        $action = app(ChangeAccountStatus::class);
        $action->lock($user, $this->operator, LockType::Administrative, self::REASON, []);
        DB::table('sessions')->insert(['id' => 'late', 'user_id' => $user->id, 'payload' => '', 'last_activity' => now()->unix()]);

        $action->unlock($user, $this->operator);

        $this->assertDatabaseMissing('sessions', ['user_id' => $user->id]);
    }

    public function test_memberships_roles_and_personal_data_stay_as_they_were(): void
    {
        $admin = $this->member($this->company(), [CompanyRole::CompanyAdmin, CompanyRole::Trainer]);
        $rows = fn () => [
            DB::table('company_memberships')->where('user_id', $admin->user_id)->get()->toArray(),
            DB::table('company_membership_roles')->where('company_membership_id', $admin->id)->orderBy('id')->get()->toArray(),
            array_diff_key($admin->user->fresh()->getAttributes(), array_flip(['status', 'password_reset_required_at', 'remember_token', 'updated_at'])),
        ];
        $before = $rows();

        $this->lockThroughThePage($admin->user);

        $this->assertEquals($before, $rows());
    }

    public function test_a_replacement_is_appointed_without_the_locked_person(): void
    {
        $company = $this->company('PT Terdampak');
        $admin = $this->onlyAdminOf($company);
        $colleague = $this->member($company, CompanyRole::Trainer);
        $this->lockThroughThePage($admin->user);

        $this->confirmPassword()->post(route('platform.companies.administrators.store', $company), ['email' => $colleague->user->email, 'valid_days' => 1])->assertSessionHasNoErrors();
        $link = null;
        Notification::assertSentOnDemand(InvitationLink::class, function (InvitationLink $notice) use (&$link) {
            $link = $notice->url;

            return true;
        });
        $this->actingAs($colleague->user)->get($link);
        $this->post(route('invitation.accept'))->assertSessionHasNoErrors();

        $this->assertSame([$colleague->user_id], app(ActiveCompanyAdmins::class)->get($company->id)->pluck('id')->all());
        $this->assertFalse($admin->user->fresh()->isActive());
        $this->assertTrue(Invitation::query()->withoutGlobalScopes()->sole()->accepted_at !== null);
        $this->actingAs($this->operator)->get(route('platform.home'))->assertDontSee('PT Terdampak');
    }

    public function test_the_administrators_page_shows_no_other_member(): void
    {
        $admin = $this->onlyAdminOf($this->company());
        $employee = $this->member($admin->company);
        $this->lockThroughThePage($admin->user);

        $this->confirmPassword()->get(route('platform.companies.administrators.index', $admin->company))
            ->assertOk()->assertSee($admin->user->email)->assertDontSee($employee->user->email);
        $this->get(route('company.members.index', $admin->company))->assertNotFound();
    }

    public function test_the_audit_log_keeps_who_whom_why_and_which_companies(): void
    {
        $company = Company::factory()->create(['name' => 'PT Satu', 'email' => 'office@example.com']);
        $admin = $this->onlyAdminOf($company);
        $second = $this->onlyAdminOf($this->company('PT Dua'), $admin->user)->company;

        $this->lockThroughThePage($admin->user);

        $entry = $this->lockEntry($admin->user);
        $this->assertSame($this->operator->id, $entry->actor_id);
        $this->assertNull($entry->company_id);
        $this->assertNotNull($entry->created_at);
        $this->assertSame([
            'reason' => self::REASON,
            'type' => 'SECURITY',
            'classification' => 'EMERGENCY',
            'companies' => [
                ['id' => $second->public_id, 'name' => 'PT Dua', 'notified' => false],
                ['id' => $company->public_id, 'name' => 'PT Satu', 'notified' => true],
            ],
            'invitations_revoked' => 0,
            'password_reset_required' => true,
        ], $entry->changes);
        $everything = AuditLog::query()->get()->toJson();
        foreach ([$admin->user->password, $admin->user->two_factor_secret, $admin->user->two_factor_recovery_codes] as $secret) {
            $this->assertStringNotContainsString(trim(json_encode($secret), '"'), $everything);
        }
    }

    /** The same person works in both. Neither company may learn about the other from this. */
    public function test_a_company_learns_nothing_about_the_other_companies(): void
    {
        $one = Company::factory()->create(['name' => 'PT Satu', 'email' => 'one@example.com']);
        $two = Company::factory()->create(['name' => 'PT Dua', 'email' => 'two@example.com', 'locale' => 'en']);
        $admin = $this->onlyAdminOf($one);
        $this->onlyAdminOf($two, $admin->user);

        $this->lockThroughThePage($admin->user);

        foreach ([[$one, 'PT Dua'], [$two, 'PT Satu']] as [$company, $otherName]) {
            $entry = AuditLog::query()->where('company_id', $company->id)->where('event', AuditEvent::LastAdministratorLocked)->sole();
            $this->assertSame(['status' => ['before' => 'ACTIVE', 'after' => 'LOCKED'], 'classification' => 'EMERGENCY'], $entry->changes);

            $replacement = $this->onlyAdminOf($company);
            $this->workIn($replacement)->get(route('company.audit.index', $company))->assertOk()
                ->assertSee(AuditEvent::LastAdministratorLocked->label())->assertDontSee([$otherName, self::REASON]);
        }

        Notification::assertSentOnDemandTimes(AdministratorLockedNotice::class, 2);
        foreach ([['one@example.com', 'PT Satu', 'PT Dua'], ['two@example.com', 'PT Dua', 'PT Satu']] as [$address, $name, $otherName]) {
            Notification::assertSentOnDemand(AdministratorLockedNotice::class, function (AdministratorLockedNotice $notice, array $channels, AnonymousNotifiable $to) use ($address, $name, $otherName, $admin) {
                if ($to->routes['mail'] !== $address) {
                    return false;
                }
                app()->setLocale($notice->locale);
                $mail = html_entity_decode((string) $notice->toMail($to)->render());

                $this->assertStringContainsString($name, $mail);
                foreach ([$otherName, self::REASON, $admin->user->email, $admin->user->name, 'mail.', ':company'] as $absent) {
                    $this->assertStringNotContainsString($absent, $mail);
                }

                return true;
            });
        }
    }

    public function test_the_locked_account_never_receives_the_notice(): void
    {
        $admin = $this->onlyAdminOf($this->company());
        $admin->user->forceFill(['pending_email' => 'pending@example.com'])->save();
        $admin->company->forceFill(['email' => strtoupper($admin->user->email)])->save();
        $this->onlyAdminOf(Company::factory()->create(['email' => 'pending@example.com']), $admin->user);

        $this->startLocking($admin->user)->assertSee(__('platform.accounts.no_address'));
        $this->lockThroughThePage($admin->user);

        Notification::assertNothingSent();
        $this->assertSame([false, false], array_column($this->lockEntry($admin->user)->changes['companies'], 'notified'));
    }

    public function test_the_page_says_when_mail_only_reaches_the_local_log(): void
    {
        $company = Company::factory()->create(['email' => 'office@example.com']);
        $admin = $this->onlyAdminOf($company);

        config(['mail.default' => 'log']);
        $this->startLocking($admin->user)->assertSee(__('invitations.local_mail.title'));
        config(['mail.default' => 'smtp']);
        $this->startLocking($admin->user)->assertDontSee(__('invitations.local_mail.title'));
    }

    public function test_an_entry_from_before_this_decision_is_still_shown(): void
    {
        $user = User::factory()->create(['status' => UserStatus::Locked]);
        AuditLog::query()->forceCreate(['event' => AuditEvent::AccountLocked, 'actor_id' => $this->operator->id, 'subject_type' => $user->getMorphClass(), 'subject_id' => $user->id]);
        $this->actingAs($this->operator);

        Livewire::test(AccountStatus::class)->set('email', $user->email)->call('find')->assertOk()->assertSee($this->operator->name);
    }
}
