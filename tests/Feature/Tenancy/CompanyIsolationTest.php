<?php

namespace Tests\Feature\Tenancy;

use App\Enums\CompanyRole;
use App\Enums\MembershipStatus;
use App\Models\CompanyMembership;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Schema;
use Tests\Concerns\CreatesIdentities;
use Tests\Concerns\PostsLivewireUpdates;
use Tests\TestCase;

class CompanyIsolationTest extends TestCase
{
    use CreatesIdentities, DatabaseTransactions, PostsLivewireUpdates;

    /** Reads the row directly: outside a request there is no company context. */
    private function assertStatus(CompanyMembership $membership, MembershipStatus $status): void
    {
        $this->assertDatabaseHas('company_memberships', ['id' => $membership->id, 'status' => $status->value]);
    }

    public function test_lists_and_details_show_only_the_active_company(): void
    {
        $admin = $this->member($this->company('PT Contoh A'), CompanyRole::CompanyAdmin);
        $companyB = $this->company('PT Contoh B');
        $this->member($companyB, CompanyRole::CompanyAdmin, $admin->user);
        $own = $this->member($admin->company);
        $foreign = $this->member($companyB);
        $this->workIn($admin);

        $this->get(route('company.members.index', $admin->company))->assertOk()
            ->assertSee($own->user->email)->assertDontSee($foreign->user->email);
        $this->get(route('company.members.show', [$admin->company, $own]))->assertOk();
        $this->get(route('company.members.show', [$admin->company, $foreign]))->assertNotFound();
        $this->get(route('company.members.show', [$admin->company, $own->id]))->assertNotFound();
    }

    public function test_a_livewire_action_cannot_reach_a_member_of_another_company(): void
    {
        $admin = $this->member($this->company('PT Contoh A'), CompanyRole::CompanyAdmin);
        $companyB = $this->company('PT Contoh B');
        $this->member($companyB, CompanyRole::CompanyAdmin, $admin->user);
        $foreign = $this->member($companyB);
        $own = $this->member($admin->company);
        $page = $this->workIn($admin)->get(route('company.members.index', $admin->company));
        $snapshot = $this->snapshotOf($page, 'organization.member-directory');

        $this->callLivewire($snapshot, 'suspend', [$foreign->public_id])->assertNotFound();
        $this->assertStatus($foreign, MembershipStatus::Active);

        $this->callLivewire($snapshot, 'suspend', [$own->public_id])->assertOk();
        $this->assertStatus($own, MembershipStatus::Suspended);
    }

    public function test_a_page_opened_in_company_a_changes_nothing_after_switching_to_b(): void
    {
        $admin = $this->member($this->company('PT Contoh A'), CompanyRole::CompanyAdmin);
        $inB = $this->member($this->company('PT Contoh B'), CompanyRole::CompanyAdmin, $admin->user);
        $target = $this->member($admin->company);
        $page = $this->workIn($admin)->get(route('company.members.index', $admin->company));
        $snapshot = $this->snapshotOf($page, 'organization.member-directory');
        $this->post(route('companies.select', $inB->company));

        $this->callLivewire($snapshot, 'suspend', [$target->public_id])->assertStatus(409);

        $this->assertStatus($target, MembershipStatus::Active);
    }

    public function test_an_open_page_stops_working_when_the_role_or_membership_is_taken_away(): void
    {
        $admin = $this->member($this->company(), CompanyRole::CompanyAdmin);
        $target = $this->member($admin->company);
        $page = $this->workIn($admin)->get(route('company.members.index', $admin->company));
        $snapshot = $this->snapshotOf($page, 'organization.member-directory');

        $admin->roles->first()->forceFill(['role' => CompanyRole::Employee])->save();
        $this->callLivewire($snapshot, 'suspend', [$target->public_id])->assertForbidden();

        $admin->forceFill(['status' => MembershipStatus::Suspended])->save();
        $this->callLivewire($snapshot, 'suspend', [$target->public_id])->assertNotFound();

        $this->assertStatus($target, MembershipStatus::Active);
    }

    public function test_an_open_page_stops_working_after_sign_out(): void
    {
        $admin = $this->member($this->company(), CompanyRole::CompanyAdmin);
        $target = $this->member($admin->company);
        $page = $this->workIn($admin)->get(route('company.members.index', $admin->company));
        $snapshot = $this->snapshotOf($page, 'organization.member-directory');
        $this->post(route('logout'));

        $this->callLivewire($snapshot, 'suspend', [$target->public_id])->assertUnauthorized();

        $this->assertStatus($target, MembershipStatus::Active);
    }

    public function test_an_admin_in_one_company_has_no_admin_rights_in_another(): void
    {
        $adminInA = $this->member($this->company('PT Contoh A'), CompanyRole::CompanyAdmin);
        $employeeInB = $this->member($this->company('PT Contoh B'), CompanyRole::Employee, $adminInA->user);
        $colleague = $this->member($employeeInB->company);
        $this->workIn($employeeInB);

        $this->get(route('company.members.index', $employeeInB->company))->assertForbidden();
        $this->get(route('company.members.show', [$employeeInB->company, $colleague]))->assertForbidden();
        $this->get(route('company.break-glass.index', $employeeInB->company))->assertForbidden();
    }

    public function test_every_table_with_a_company_is_scoped_or_a_reviewed_exception(): void
    {
        $tables = collect(Schema::getTables(schema: Schema::getCurrentSchemaName()))->pluck('name')
            ->filter(fn (string $table) => Schema::hasColumn($table, 'company_id'))->sort()->values()->all();

        $this->assertSame(['audit_logs', 'break_glass_grants', 'company_membership_roles', 'company_memberships', 'departments', 'invitation_roles', 'invitations', 'positions'], $tables);
    }
}
