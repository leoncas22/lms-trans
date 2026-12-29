<?php

namespace Tests\Feature\Organization;

use App\Enums\AuditEvent;
use App\Enums\CompanyRole;
use App\Livewire\Organization\MemberDirectory;
use App\Models\CompanyMembership;
use App\Models\Department;
use App\Models\Position;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Concerns\CreatesIdentities;
use Tests\TestCase;

class MemberManagementTest extends TestCase
{
    use CreatesIdentities, DatabaseTransactions;

    private CompanyMembership $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = $this->member($this->company('PT Contoh A'), CompanyRole::CompanyAdmin);
    }

    /**
     * @param  array<string, mixed>  $changes
     * @return array<string, mixed>
     */
    private function form(array $changes = []): array
    {
        return ['display_name' => '', 'employee_number' => '', 'department' => '', 'position' => '', 'employment_status' => '', 'hired_on' => '', ...$changes];
    }

    public function test_editing_a_member_changes_the_membership_and_never_the_global_account(): void
    {
        $member = $this->member($this->admin->company);
        $elsewhere = $this->member($this->company('PT Contoh B'), CompanyRole::Employee, $member->user);
        $department = Department::factory()->for($this->admin->company)->create();
        $position = Position::factory()->for($this->admin->company)->create(['department_id' => $department->id]);
        $account = $member->user->only(['name', 'email', 'status', 'locale']);
        $this->workIn($this->admin);

        $this->put(route('company.members.update', [$this->admin->company, $member]), $this->form([
            'display_name' => 'Alex di Kantor', 'employee_number' => 'K-001', 'department' => $department->public_id, 'position' => $position->public_id,
            'employment_status' => 'CONTRACT', 'hired_on' => '2026-01-15',
            'name' => 'Hijacked', 'email' => 'hijacked@example.com', 'status' => 'SUSPENDED', 'company_id' => $elsewhere->company_id, 'user_id' => $this->admin->user_id, 'roles' => ['COMPANY_ADMIN'],
        ]))->assertSessionHasNoErrors()->assertRedirect(route('company.members.show', [$this->admin->company, $member]));

        $this->assertDatabaseHas('company_memberships', [
            'id' => $member->id, 'company_id' => $member->company_id, 'user_id' => $member->user_id, 'status' => 'ACTIVE', 'display_name' => 'Alex di Kantor',
            'employee_number' => 'K-001', 'department_id' => $department->id, 'position_id' => $position->id, 'employment_status' => 'CONTRACT', 'hired_on' => '2026-01-15',
        ]);
        $this->assertSame($account, $member->user->fresh()->only(['name', 'email', 'status', 'locale']));
        $this->assertDatabaseHas('company_memberships', ['id' => $elsewhere->id, 'display_name' => null, 'employee_number' => null]);
        $this->assertDatabaseCount('company_membership_roles', 3);
        $entry = $this->admin->company->auditEntries()->where('event', AuditEvent::MembershipUpdated)->sole();
        $this->assertSame(['before' => null, 'after' => $department->name], $entry->changes['department']);
        $this->get(route('company.members.show', [$this->admin->company, $member]))->assertSee('Alex di Kantor')->assertSee($position->name)->assertSee(__('companies.employment_status.CONTRACT'));
    }

    public function test_an_employee_number_is_unique_inside_one_company_only(): void
    {
        $member = $this->member($this->admin->company);
        $this->admin->forceFill(['employee_number' => 'K-001'])->save();
        $this->member($this->company('PT Contoh B'))->forceFill(['employee_number' => 'K-002'])->save();
        $this->workIn($this->admin);
        $url = route('company.members.update', [$this->admin->company, $member]);

        $this->put($url, $this->form(['employee_number' => 'k-001']))->assertSessionHasErrors('employee_number');
        $this->put($url, $this->form(['employee_number' => 'K-002']))->assertSessionHasNoErrors();
        $this->put($url, $this->form(['employee_number' => 'K-002', 'display_name' => 'Same number again']))->assertSessionHasNoErrors();
    }

    public function test_only_active_departments_and_positions_of_this_company_can_be_assigned(): void
    {
        $member = $this->member($this->admin->company);
        $foreign = $this->company('PT Contoh B');
        $own = Department::factory()->for($this->admin->company)->create();
        $this->workIn($this->admin);
        $url = route('company.members.update', [$this->admin->company, $member]);

        foreach ([Department::factory()->for($foreign)->create()->public_id, Department::factory()->for($this->admin->company)->archived()->create()->public_id, (string) $own->id] as $value) {
            $this->put($url, $this->form(['department' => $value]))->assertSessionHasErrors('department');
        }
        foreach ([Position::factory()->for($foreign)->create()->public_id, Position::factory()->for($this->admin->company)->archived()->create()->public_id] as $value) {
            $this->put($url, $this->form(['position' => $value]))->assertSessionHasErrors('position');
        }
        $ofDepartment = Position::factory()->for($this->admin->company)->create(['department_id' => $own->id]);
        $this->put($url, $this->form(['position' => $ofDepartment->public_id]))->assertSessionHasErrors('position');

        $this->assertDatabaseHas('company_memberships', ['id' => $member->id, 'department_id' => null, 'position_id' => null]);
    }

    public function test_a_department_archived_later_stays_with_the_member_when_other_data_changes(): void
    {
        $department = Department::factory()->for($this->admin->company)->archived()->create();
        $member = $this->member($this->admin->company);
        $member->forceFill(['department_id' => $department->id])->save();
        $this->workIn($this->admin);

        $this->put(route('company.members.update', [$this->admin->company, $member]), $this->form(['department' => $department->public_id, 'display_name' => 'Baru']))->assertSessionHasNoErrors();

        $this->assertDatabaseHas('company_memberships', ['id' => $member->id, 'department_id' => $department->id, 'display_name' => 'Baru']);
    }

    #[TestWith(['employment_status', 'KING'])]
    #[TestWith(['hired_on', '31-12-2026'])]
    #[TestWith(['hired_on', '1899-01-01'])]
    public function test_invalid_employment_data_is_refused(string $field, string $value): void
    {
        $member = $this->member($this->admin->company);

        $this->workIn($this->admin)->put(route('company.members.update', [$this->admin->company, $member]), $this->form([$field => $value]))->assertSessionHasErrors($field);
    }

    public function test_the_directory_filters_by_department_position_account_and_membership(): void
    {
        $company = $this->admin->company;
        $department = Department::factory()->for($company)->create();
        $position = Position::factory()->for($company)->create();
        $inDepartment = $this->member($company);
        $inDepartment->forceFill(['department_id' => $department->id])->save();
        $inPosition = $this->member($company);
        $inPosition->forceFill(['position_id' => $position->id])->save();
        $locked = $this->member($company);
        $locked->user->forceFill(['status' => 'LOCKED'])->save();
        $suspended = $this->member($company);
        $suspended->forceFill(['status' => 'SUSPENDED', 'suspended_at' => now(), 'employee_number' => 'ZZ-77'])->save();
        $this->actingAs($this->admin->user);
        $this->enterContext($this->admin);
        $everyone = [$inDepartment, $inPosition, $locked, $suspended];

        foreach ([['department', $department->public_id, $inDepartment], ['position', $position->public_id, $inPosition], ['account', 'LOCKED', $locked], ['status', 'SUSPENDED', $suspended], ['search', 'zz-77', $suspended]] as [$filter, $value, $expected]) {
            $directory = Livewire::test(MemberDirectory::class)->set($filter, $value)->assertSee($expected->user->email);
            foreach ($everyone as $other) {
                if ($other !== $expected) {
                    $directory->assertDontSee($other->user->email);
                }
            }
        }
        Livewire::test(MemberDirectory::class)->set('status', 'NONSENSE')->set('department', 'nonsense')->assertOk()->assertSee(__('companies.members.no_results'));
    }

    public function test_a_company_admin_suspends_members_but_not_another_admin(): void
    {
        $member = $this->member($this->admin->company);
        $otherAdmin = $this->member($this->admin->company, CompanyRole::CompanyAdmin);
        $this->workIn($this->admin);

        $this->post(route('company.members.suspend', [$this->admin->company, $member]))->assertSessionHasNoErrors()->assertRedirect();
        $this->assertDatabaseHas('company_memberships', ['id' => $member->id, 'status' => 'SUSPENDED']);
        $this->post(route('company.members.reactivate', [$this->admin->company, $member]))->assertSessionHasNoErrors();
        $this->assertDatabaseHas('company_memberships', ['id' => $member->id, 'status' => 'ACTIVE']);

        $this->post(route('company.members.suspend', [$this->admin->company, $otherAdmin]))->assertForbidden();
        $this->post(route('company.members.suspend', [$this->admin->company, $this->admin]))->assertForbidden();
        $this->assertDatabaseHas('company_memberships', ['id' => $otherAdmin->id, 'status' => 'ACTIVE']);
    }

    public function test_a_suspended_member_loses_access_at_the_next_request(): void
    {
        $member = $this->member($this->admin->company);
        $this->workIn($member)->get(route('company.home', $member->company))->assertOk();
        $member->forceFill(['status' => 'SUSPENDED', 'suspended_at' => now()])->save();

        $this->get(route('company.home', $member->company))->assertNotFound();
        $this->get(route('company.members.show', [$member->company, $member]))->assertNotFound();
    }

    public function test_a_member_reads_only_their_own_page_and_changes_nothing(): void
    {
        $member = $this->member($this->admin->company, [CompanyRole::Trainer, CompanyRole::Employee]);
        $colleague = $this->member($this->admin->company);
        $company = $this->admin->company;
        $this->workIn($member)->confirmPassword();

        $this->get(route('company.members.show', [$company, $member]))->assertOk();
        foreach ([$member, $colleague] as $target) {
            $this->get(route('company.members.edit', [$company, $target]))->assertForbidden();
            $this->put(route('company.members.update', [$company, $target]), $this->form(['display_name' => 'X']))->assertForbidden();
            $this->get(route('company.members.roles.edit', [$company, $target]))->assertForbidden();
            $this->put(route('company.members.roles.update', [$company, $target]), ['roles' => ['TRAINER']])->assertForbidden();
            $this->post(route('company.members.suspend', [$company, $target]))->assertForbidden();
        }
    }

    public function test_the_member_page_shows_the_history_and_permissions_to_an_admin(): void
    {
        $member = $this->member($this->admin->company);
        $this->workIn($this->admin);
        $this->post(route('company.members.suspend', [$this->admin->company, $member]));

        $this->get(route('company.members.show', [$this->admin->company, $member]))
            ->assertSee(AuditEvent::MembershipSuspended->label())
            ->assertSee(__('companies.permissions.VIEW_OWN_MEMBERSHIP'))
            ->assertDontSee(__('companies.permissions.VIEW_AUDIT_LOG'));
    }
}
