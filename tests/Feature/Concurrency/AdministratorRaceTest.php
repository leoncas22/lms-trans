<?php

namespace Tests\Feature\Concurrency;

use App\Actions\Organization\AcceptInvitation;
use App\Actions\Organization\ChangeCatalogStatus;
use App\Actions\Organization\SuspendMembership;
use App\Actions\Organization\SyncMembershipRoles;
use App\Actions\Organization\UpdateMembership;
use App\Actions\Platform\ChangeAccountStatus;
use App\Actions\Platform\RevokeCompanyAdmin;
use App\Enums\AuditEvent;
use App\Enums\CompanyRole;
use App\Enums\LockType;
use App\Enums\PlatformRole;
use App\Models\Company;
use App\Models\CompanyMembership;
use App\Models\Department;
use App\Models\Invitation;
use App\Models\PlatformRoleAssignment;
use App\Models\User;
use App\Queries\Organization\ActiveCompanyAdmins;
use App\Support\Tenancy\CompanyContext;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Concerns\RunsConcurrently;
use Tests\TestCase;

/** Two connections at the same moment. This process is one of them and the worker is the other. */
class AdministratorRaceTest extends TestCase
{
    use RunsConcurrently;

    private User $superAdmin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpConcurrency();
        $this->superAdmin = $this->superAdmin();
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function removals(): array
    {
        return [
            'suspend and suspend' => ['suspend', 'suspend'],
            'suspend and revoke' => ['suspend', 'revoke'],
            'revoke and suspend' => ['revoke', 'suspend'],
            'revoke and revoke' => ['revoke', 'revoke'],
        ];
    }

    #[DataProvider('removals')]
    public function test_the_second_removal_waits_and_is_refused(string $first, string $second): void
    {
        [$one, $two] = $this->administrators($company = $this->company());

        DB::beginTransaction();
        $this->remove($first, $one);
        $worker = $this->startWorker($second, $two->id, $this->superAdmin->id);
        $this->assertWaits($worker);
        DB::commit();

        $this->assertSame('refused', $this->resultOf($worker));
        $this->assertSame([$two->user_id], $this->activeAdmins($company));
        $this->assertSame([$one->id], $this->removalsInAuditLog($company));
    }

    #[DataProvider('removals')]
    public function test_a_removal_that_is_rolled_back_leaves_no_trace_and_lets_the_other_through(string $first, string $second): void
    {
        [$one, $two] = $this->administrators($company = $this->company());

        DB::beginTransaction();
        $this->remove($first, $one);
        $worker = $this->startWorker($second, $two->id, $this->superAdmin->id);
        $this->assertWaits($worker);
        DB::rollBack();

        $this->assertSame('done', $this->resultOf($worker));
        $this->assertSame([$one->user_id], $this->activeAdmins($company));
        $this->assertSame([$two->id], $this->removalsInAuditLog($company));
    }

    public function test_only_one_of_two_removals_released_together_succeeds(): void
    {
        [$one, $two] = $this->administrators($company = $this->company());

        DB::beginTransaction();
        Company::query()->whereKey($company->id)->lockForUpdate()->sole();
        $workers = [$this->startWorker('suspend', $one->id, $this->superAdmin->id), $this->startWorker('revoke', $two->id, $this->superAdmin->id)];
        array_map($this->assertWaits(...), $workers);
        DB::commit();

        $this->assertEqualsCanonicalizing(['done', 'refused'], array_map($this->resultOf(...), $workers));
        $this->assertCount(1, $this->activeAdmins($company));
        $this->assertCount(1, $this->removalsInAuditLog($company));
    }

    /**
     * @return array<string, array{string}>
     */
    public static function waysToLoseTheRole(): array
    {
        return ['suspend' => ['suspend'], 'revoke' => ['revoke']];
    }

    #[DataProvider('waysToLoseTheRole')]
    public function test_a_removal_waits_for_the_other_administrators_account_to_be_locked(string $second): void
    {
        [$one, $two] = $this->administrators($company = $this->company());

        DB::beginTransaction();
        $this->lockAccount($one, []);
        $worker = $this->startWorker($second, $two->id, $this->superAdmin->id);
        $this->assertWaits($worker);
        DB::commit();

        $this->assertSame('refused', $this->resultOf($worker));
        $this->assertSame([$two->user_id], $this->activeAdmins($company));
    }

    /** The operator saw no affected company. Meanwhile the other administrator loses the role, so they must be asked again. */
    #[DataProvider('waysToLoseTheRole')]
    public function test_locking_an_account_asks_again_when_the_other_administrator_was_removed(string $first): void
    {
        [$one, $two] = $this->administrators($company = $this->company());

        DB::beginTransaction();
        $this->remove($first, $one);
        $worker = $this->startWorker('lock-account', $two->user_id, $this->superAdmin->id);
        $this->assertWaits($worker);
        DB::commit();

        $this->assertSame('changed', $this->resultOf($worker));
        $this->assertSame([$two->user_id], $this->activeAdmins($company));
        $this->assertSame(0, DB::table('audit_logs')->where('event', AuditEvent::AccountLocked->value)->count());

        $this->lockAccount($two, [$company->public_id]);
        $this->assertSame([], $this->activeAdmins($company));
    }

    public function test_two_administrators_locked_at_once_do_not_leave_a_company_empty_unnoticed(): void
    {
        [$one, $two] = $this->administrators($company = $this->company());

        DB::beginTransaction();
        Company::query()->whereKey($company->id)->lockForUpdate()->sole();
        $workers = array_map(fn (CompanyMembership $member) => $this->startWorker('lock-account', $member->user_id, $this->superAdmin->id), [$one, $two]);
        array_map($this->assertWaits(...), $workers);
        DB::commit();

        $this->assertEqualsCanonicalizing(['done', 'changed'], array_map($this->resultOf(...), $workers));
        $this->assertCount(1, $this->activeAdmins($company));
    }

    public function test_two_super_admins_cannot_lock_each_other(): void
    {
        $other = $this->superAdmin();

        DB::beginTransaction();
        app(ChangeAccountStatus::class)->lock($other, $this->superAdmin, LockType::Administrative, 'Two at once.', []);
        $worker = $this->startWorker('lock-account', $this->superAdmin->id, $other->id);
        $this->assertWaits($worker);
        DB::commit();

        $this->assertSame('refused', $this->resultOf($worker));
        $this->assertTrue($this->superAdmin->fresh()->isActive());
    }

    public function test_revoking_keeps_a_role_that_was_given_at_the_same_moment(): void
    {
        [$one] = $this->administrators($this->company());

        DB::beginTransaction();
        app(SyncMembershipRoles::class)->handle($one, [CompanyRole::CompanyAdmin, CompanyRole::Trainer], $this->superAdmin);
        $worker = $this->startWorker('revoke', $one->id, $this->superAdmin->id);
        $this->assertWaits($worker);
        DB::commit();

        $this->assertSame('done', $this->resultOf($worker));
        $this->assertSame(['TRAINER'], DB::table('company_membership_roles')->where('company_membership_id', $one->id)->pluck('role')->all());
    }

    public function test_a_department_cannot_be_archived_while_someone_is_placed_in_it(): void
    {
        $company = $this->company();
        [$one, $two] = $this->administrators($company);
        $department = Department::factory()->for($company)->create();

        DB::beginTransaction();
        app(CompanyContext::class)->enter($one);
        app(UpdateMembership::class)->handle($two, ['department_id' => $department->id], $one->user);
        $worker = $this->startWorker('archive', $department->id, $one->user_id);
        $this->assertWaits($worker);
        DB::commit();

        $this->assertSame('refused', $this->resultOf($worker));
        $this->assertSame('ACTIVE', DB::table('departments')->where('id', $department->id)->value('status'));
    }

    /**
     * @return array<string, array{string}>
     */
    public static function placements(): array
    {
        return ['a member' => ['place'], 'an invitation' => ['invite-into'], 'a position' => ['add-position']];
    }

    #[DataProvider('placements')]
    public function test_nothing_is_placed_in_a_department_that_is_being_archived(string $action): void
    {
        [$one] = $this->administrators($company = $this->company());
        $department = Department::factory()->for($company)->create();

        DB::beginTransaction();
        app(CompanyContext::class)->enter($one);
        app(ChangeCatalogStatus::class)->archive($department, $one->user);
        $worker = $this->startWorker($action, $department->id, $one->user_id);
        $this->assertWaits($worker);
        DB::commit();

        $this->assertSame('refused', $this->resultOf($worker));
        $this->assertSame('ARCHIVED', DB::table('departments')->where('id', $department->id)->value('status'));
    }

    /** Companies must not hold each other up. Two that did could also end in a deadlock. */
    public function test_accepting_in_one_company_does_not_hold_up_another(): void
    {
        [$mine, $theirs] = [$this->invitation($this->company()), $this->invitation($this->company())];

        DB::beginTransaction();
        app(AcceptInvitation::class)->withAccount($mine, User::query()->firstWhere('email', $mine->email));
        $worker = $this->startWorker('accept', $theirs->id, User::query()->firstWhere('email', $theirs->email)->id);

        $this->assertSame('done', $this->resultOf($worker));
        DB::commit();
    }

    public function test_suspending_in_one_company_does_not_hold_up_an_invitation_in_another(): void
    {
        [$one] = $this->administrators($this->company());
        $other = $this->company();
        [$inviter] = $this->administrators($other);

        DB::beginTransaction();
        app(SuspendMembership::class)->handle($one, $this->superAdmin);
        $worker = $this->startWorker('invite', $other->id, $inviter->user_id);

        $this->assertSame('done', $this->resultOf($worker));
        DB::commit();
    }

    public function test_clearing_up_keeps_the_audit_log_protected(): void
    {
        [$one] = $this->administrators($this->company());
        $this->remove('suspend', $one);
        $this->removeCommittedRows();
        $this->assertDatabaseCount('audit_logs', 0);

        [$one] = $this->administrators($this->company());
        $this->superAdmin = $this->superAdmin();
        $this->remove('suspend', $one);

        foreach ([fn () => DB::table('audit_logs')->delete(), fn () => DB::table('audit_logs')->update(['event' => 'changed'])] as $attempt) {
            try {
                $attempt();
                $this->fail('The audit log accepted a change.');
            } catch (QueryException $exception) {
                $this->assertStringContainsString('audit_logs is append only', $exception->getMessage());
            }
        }
    }

    private function remove(string $how, CompanyMembership $administrator): void
    {
        match ($how) {
            'suspend' => app(SuspendMembership::class)->handle($administrator, $this->superAdmin),
            'revoke' => app(RevokeCompanyAdmin::class)->handle($administrator, $this->superAdmin),
        };
    }

    /**
     * @param  list<string>  $confirmedCompanies
     */
    private function lockAccount(CompanyMembership $member, array $confirmedCompanies): void
    {
        app(ChangeAccountStatus::class)->lock($member->user, $this->superAdmin, LockType::Administrative, 'Suspected theft.', $confirmedCompanies);
    }

    private function company(): Company
    {
        return Company::factory()->create(['code' => 'RACE-'.fake()->unique()->numberBetween(1000, 9999)]);
    }

    private function user(): User
    {
        return User::factory()->create(['email' => 'race-'.fake()->unique()->uuid().'@example.com']);
    }

    private function superAdmin(): User
    {
        $user = $this->user();
        PlatformRoleAssignment::query()->forceCreate(['user_id' => $user->id, 'role' => PlatformRole::SuperAdmin]);

        return $user;
    }

    /**
     * @return list<CompanyMembership>
     */
    private function administrators(Company $company): array
    {
        return array_map(fn () => CompanyMembership::factory()->for($company)->for($this->user())->withRoles(CompanyRole::CompanyAdmin)->create(), [1, 2]);
    }

    private function invitation(Company $company): Invitation
    {
        return Invitation::factory()->for($company)->withRoles(CompanyRole::Employee)->create(['email' => $this->user()->email, 'invited_by' => $this->user()->id]);
    }

    /**
     * @return list<int>
     */
    private function activeAdmins(Company $company): array
    {
        return app(ActiveCompanyAdmins::class)->get($company->id)->pluck('id')->all();
    }

    /**
     * @return list<int>
     */
    private function removalsInAuditLog(Company $company): array
    {
        return DB::table('audit_logs')->where('company_id', $company->id)
            ->whereIn('event', [AuditEvent::MembershipSuspended->value, AuditEvent::MembershipRolesChanged->value])->pluck('subject_id')->all();
    }
}
