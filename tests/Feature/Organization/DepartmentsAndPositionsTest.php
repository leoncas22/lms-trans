<?php

namespace Tests\Feature\Organization;

use App\Enums\AuditEvent;
use App\Enums\CompanyRole;
use App\Models\Company;
use App\Models\CompanyMembership;
use App\Models\Department;
use App\Models\Position;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Concerns\CreatesIdentities;
use Tests\TestCase;

class DepartmentsAndPositionsTest extends TestCase
{
    use CreatesIdentities, DatabaseTransactions;

    private Company $company;

    private CompanyMembership $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->company = $this->company('PT Contoh A');
        $this->admin = $this->member($this->company, CompanyRole::CompanyAdmin);
    }

    public function test_a_department_is_created_edited_archived_and_restored(): void
    {
        $this->workIn($this->admin);

        $this->post(route('company.departments.store', $this->company), ['department_code' => 'ops', 'name' => 'Operasional', 'description' => 'Gudang'])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('departments', ['company_id' => $this->company->id, 'code' => 'OPS', 'status' => 'ACTIVE']);
        $department = Department::query()->withoutGlobalScopes()->where('company_id', $this->company->id)->sole();

        $this->put(route('company.departments.update', [$this->company, $department]), ['department_code' => 'OPS', 'name' => 'Operasi'])->assertSessionHasNoErrors();
        $this->post(route('company.departments.archive', [$this->company, $department]))->assertSessionHasNoErrors();
        $this->assertDatabaseHas('departments', ['id' => $department->id, 'name' => 'Operasi', 'status' => 'ARCHIVED']);
        $this->post(route('company.departments.restore', [$this->company, $department]))->assertSessionHasNoErrors();
        $this->assertDatabaseHas('departments', ['id' => $department->id, 'status' => 'ACTIVE', 'archived_at' => null]);

        foreach ([AuditEvent::DepartmentCreated, AuditEvent::DepartmentUpdated, AuditEvent::DepartmentArchived, AuditEvent::DepartmentRestored] as $event) {
            $this->assertDatabaseHas('audit_logs', ['event' => $event->value, 'company_id' => $this->company->id, 'subject_id' => $department->id, 'actor_id' => $this->admin->user_id]);
        }
    }

    public function test_a_position_is_created_edited_archived_and_restored(): void
    {
        $department = Department::factory()->for($this->company)->create();
        $this->workIn($this->admin);

        $this->post(route('company.positions.store', $this->company), ['position_code' => 'spv', 'name' => 'Supervisor', 'department' => $department->public_id])->assertSessionHasNoErrors();
        $position = Position::query()->withoutGlobalScopes()->where('company_id', $this->company->id)->sole();
        $this->assertSame('SPV', $position->code);
        $this->assertSame($department->id, $position->department_id);

        $this->put(route('company.positions.update', [$this->company, $position]), ['position_code' => 'SPV', 'name' => 'Penyelia', 'department' => ''])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('positions', ['id' => $position->id, 'name' => 'Penyelia', 'department_id' => null]);
        $this->post(route('company.positions.archive', [$this->company, $position]))->assertSessionHasNoErrors();
        $this->post(route('company.positions.restore', [$this->company, $position]))->assertSessionHasNoErrors();

        foreach ([AuditEvent::PositionCreated, AuditEvent::PositionUpdated, AuditEvent::PositionArchived, AuditEvent::PositionRestored] as $event) {
            $this->assertDatabaseHas('audit_logs', ['event' => $event->value, 'company_id' => $this->company->id, 'subject_id' => $position->id]);
        }
    }

    #[TestWith(['departments', 'department'])]
    #[TestWith(['positions', 'position'])]
    public function test_codes_are_unique_inside_one_company_only(string $resource, string $name): void
    {
        $model = $name === 'department' ? Department::class : Position::class;
        $model::factory()->for($this->company)->create(['code' => 'SAMA']);
        $model::factory()->for($this->company('PT Contoh B'))->create(['code' => 'LAIN']);
        $this->workIn($this->admin);

        $this->post(route("company.{$resource}.store", $this->company), ["{$name}_code" => 'sama', 'name' => 'Satu'])->assertSessionHasErrors("{$name}_code");
        $this->post(route("company.{$resource}.store", $this->company), ["{$name}_code" => 'lain', 'name' => 'Dua'])->assertSessionHasNoErrors();
        $this->post(route("company.{$resource}.store", $this->company), ["{$name}_code" => 'a b', 'name' => ''])->assertSessionHasErrors(["{$name}_code", 'name']);
    }

    #[TestWith(['departments', 'department'])]
    #[TestWith(['positions', 'position'])]
    public function test_a_record_with_members_cannot_be_archived(string $resource, string $name): void
    {
        $model = $name === 'department' ? Department::class : Position::class;
        $record = $model::factory()->for($this->company)->create();
        $member = $this->member($this->company);
        $member->forceFill(["{$name}_id" => $record->id])->save();
        $this->workIn($this->admin);

        $this->post(route("company.{$resource}.archive", [$this->company, $record]))->assertSessionHasErrors('record');
        $this->assertDatabaseHas($resource, ['id' => $record->id, 'status' => 'ACTIVE']);

        $member->forceFill(['status' => 'ENDED', 'ended_at' => now()])->save();
        $this->post(route("company.{$resource}.archive", [$this->company, $record]))->assertSessionHasNoErrors();
        $this->assertDatabaseHas($resource, ['id' => $record->id, 'status' => 'ARCHIVED']);
    }

    public function test_departments_and_their_positions_stay_consistent(): void
    {
        $department = Department::factory()->for($this->company)->create();
        $position = Position::factory()->for($this->company)->create(['department_id' => $department->id]);
        $this->workIn($this->admin);

        $this->post(route('company.departments.archive', [$this->company, $department]))->assertSessionHasErrors('record');
        $this->post(route('company.positions.archive', [$this->company, $position]))->assertSessionHasNoErrors();
        $this->post(route('company.departments.archive', [$this->company, $department]))->assertSessionHasNoErrors();
        $this->post(route('company.positions.restore', [$this->company, $position]))->assertSessionHasErrors('record');
        $this->post(route('company.positions.store', $this->company), ['position_code' => 'X1', 'name' => 'X', 'department' => $department->public_id])->assertSessionHasErrors('department');
    }

    #[TestWith(['departments'])]
    #[TestWith(['positions'])]
    public function test_the_database_refuses_to_delete_a_record_in_use(string $resource): void
    {
        $record = ($resource === 'departments' ? Department::class : Position::class)::factory()->for($this->company)->create();
        $this->member($this->company)->forceFill([($resource === 'departments' ? 'department_id' : 'position_id') => $record->id])->save();

        $this->expectException(QueryException::class);
        DB::table($resource)->where('id', $record->id)->delete();
    }

    #[TestWith(['departments', 'department'])]
    #[TestWith(['positions', 'position'])]
    public function test_records_of_another_company_are_not_found_even_for_an_admin_of_both(string $resource, string $name): void
    {
        $companyB = $this->company('PT Contoh B');
        $this->member($companyB, CompanyRole::CompanyAdmin, $this->admin->user);
        $foreign = ($name === 'department' ? Department::class : Position::class)::factory()->for($companyB)->create();
        $this->workIn($this->admin);
        $form = ["{$name}_code" => 'X', 'name' => 'Diubah'];

        $this->get(route("company.{$resource}.index", $this->company))->assertOk()->assertDontSee($foreign->name);
        $this->get(route("company.{$resource}.edit", [$this->company, $foreign]))->assertNotFound();
        $this->put(route("company.{$resource}.update", [$this->company, $foreign]), $form)->assertNotFound();
        $this->post(route("company.{$resource}.archive", [$this->company, $foreign]))->assertNotFound();
        $this->post(route("company.{$resource}.restore", [$this->company, $foreign]))->assertNotFound();

        $this->assertDatabaseHas($resource, ['id' => $foreign->id, 'name' => $foreign->name, 'status' => 'ACTIVE']);
    }

    #[TestWith([CompanyRole::Trainer])]
    #[TestWith([CompanyRole::Employee])]
    public function test_other_roles_reach_neither(CompanyRole $role): void
    {
        $member = $this->member($this->company, $role);
        $department = Department::factory()->for($this->company)->create();
        $this->workIn($member);

        foreach (['departments', 'positions'] as $resource) {
            $this->get(route("company.{$resource}.index", $this->company))->assertForbidden();
            $this->get(route("company.{$resource}.create", $this->company))->assertForbidden();
            $this->post(route("company.{$resource}.store", $this->company), ['name' => 'X'])->assertForbidden();
        }
        $this->post(route('company.departments.archive', [$this->company, $department]))->assertForbidden();
    }

    public function test_the_lists_search_and_filter(): void
    {
        Department::factory()->for($this->company)->create(['name' => 'Alfa', 'code' => 'AL']);
        Department::factory()->for($this->company)->archived()->create(['name' => 'Beta', 'code' => 'BE']);
        $this->workIn($this->admin);

        $this->get(route('company.departments.index', [$this->company, 'q' => 'alf']))->assertSee('Alfa')->assertDontSee('Beta');
        $this->get(route('company.departments.index', [$this->company, 'status' => 'ARCHIVED']))->assertSee('Beta')->assertDontSee('Alfa');
    }
}
