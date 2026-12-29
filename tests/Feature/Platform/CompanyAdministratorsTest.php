<?php

namespace Tests\Feature\Platform;

use App\Enums\AuditEvent;
use App\Enums\CompanyRole;
use App\Enums\MembershipStatus;
use App\Models\CompanyMembership;
use App\Models\Invitation;
use App\Notifications\Organization\InvitationLink;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Notification;
use Tests\Concerns\CreatesIdentities;
use Tests\TestCase;

class CompanyAdministratorsTest extends TestCase
{
    use CreatesIdentities, DatabaseTransactions;

    private function actingAsSuperAdmin(): static
    {
        $this->actingAs($this->superAdmin());

        return $this->confirmPassword();
    }

    /**
     * @return list<string>
     */
    private function rolesOf(CompanyMembership $membership): array
    {
        return $membership->roles()->withoutGlobalScopes()->pluck('role')->map(fn (CompanyRole $role) => $role->value)->sort()->values()->all();
    }

    public function test_a_super_admin_invites_resends_and_revokes_an_administrator(): void
    {
        Notification::fake();
        $company = $this->company();
        $this->actingAsSuperAdmin();

        $this->post(route('platform.companies.administrators.store', $company), ['email' => 'New.Admin@example.com', 'valid_days' => 3])->assertSessionHasNoErrors();
        $invitation = Invitation::query()->withoutGlobalScopes()->where('company_id', $company->id)->sole();
        $this->assertSame('new.admin@example.com', $invitation->email);
        $this->get(route('platform.companies.administrators.index', $company))->assertSee('new.admin@example.com');

        $this->post(route('platform.companies.invitations.resend', [$company, $invitation]))->assertSessionHasNoErrors();
        $this->assertNotSame($invitation->token_hash, $invitation->newQueryWithoutScopes()->find($invitation->id)->token_hash);
        Notification::assertSentOnDemandTimes(InvitationLink::class, 2);

        $this->post(route('platform.companies.invitations.revoke', [$company, $invitation]))->assertSessionHasNoErrors();
        $this->assertDatabaseHas('audit_logs', ['event' => AuditEvent::InvitationRevoked->value, 'subject_id' => $invitation->id, 'company_id' => $company->id]);
    }

    public function test_administrators_are_deactivated_activated_and_lose_the_role(): void
    {
        $first = $this->member($this->company(), CompanyRole::CompanyAdmin);
        $second = $this->member($first->company, [CompanyRole::CompanyAdmin, CompanyRole::Trainer]);
        $this->actingAsSuperAdmin();
        $url = fn (string $step, CompanyMembership $membership) => route('platform.companies.administrators.'.$step, [$membership->company, $membership->public_id]);

        $this->get(route('platform.companies.administrators.index', $first->company))->assertOk()->assertSee($first->user->email)->assertSee($second->user->email);

        $this->post($url('suspend', $first))->assertSessionHasNoErrors();
        $this->assertDatabaseHas('company_memberships', ['id' => $first->id, 'status' => MembershipStatus::Suspended->value]);
        $this->post($url('reactivate', $first))->assertSessionHasNoErrors();
        $this->assertDatabaseHas('company_memberships', ['id' => $first->id, 'status' => MembershipStatus::Active->value]);

        $this->post($url('revoke', $second))->assertSessionHasNoErrors();
        $this->assertSame(['TRAINER'], $this->rolesOf($second));

        $this->assertDatabaseHas('audit_logs', ['event' => AuditEvent::MembershipRolesChanged->value, 'subject_id' => $second->id, 'actor_id' => auth()->id()]);
    }

    public function test_an_administrator_without_another_role_stays_an_employee(): void
    {
        $first = $this->member($this->company(), CompanyRole::CompanyAdmin);
        $this->member($first->company, CompanyRole::CompanyAdmin);
        $this->actingAsSuperAdmin();

        $this->post(route('platform.companies.administrators.revoke', [$first->company, $first->public_id]))->assertSessionHasNoErrors();

        $this->assertSame(['EMPLOYEE'], $this->rolesOf($first));
    }

    public function test_the_last_administrator_cannot_be_removed(): void
    {
        $only = $this->member($this->company(), CompanyRole::CompanyAdmin);
        $this->actingAsSuperAdmin();

        foreach (['suspend', 'revoke'] as $step) {
            $this->post(route('platform.companies.administrators.'.$step, [$only->company, $only->public_id]))->assertSessionHasErrors('membership');
        }

        $this->assertDatabaseHas('company_memberships', ['id' => $only->id, 'status' => MembershipStatus::Active->value]);
        $this->assertSame(['COMPANY_ADMIN'], $this->rolesOf($only));
    }

    public function test_platform_pages_do_not_reach_ordinary_members_or_other_companies(): void
    {
        $admin = $this->member($this->company('PT Contoh A'), CompanyRole::CompanyAdmin);
        $this->member($admin->company, CompanyRole::CompanyAdmin);
        $employee = $this->member($admin->company);
        $other = $this->company('PT Contoh B');
        $employeeInvitation = Invitation::factory()->for($admin->company)->withRoles(CompanyRole::Employee)->create();
        $adminInvitation = Invitation::factory()->for($admin->company)->withRoles(CompanyRole::CompanyAdmin)->create();
        $this->actingAsSuperAdmin();

        foreach (['suspend', 'reactivate', 'revoke'] as $step) {
            $this->post(route('platform.companies.administrators.'.$step, [$admin->company, $employee->public_id]))->assertNotFound();
            $this->post(route('platform.companies.administrators.'.$step, [$other, $admin->public_id]))->assertNotFound();
        }
        foreach (['resend', 'revoke'] as $step) {
            $this->post(route('platform.companies.invitations.'.$step, [$admin->company, $employeeInvitation]))->assertNotFound();
            $this->post(route('platform.companies.invitations.'.$step, [$other, $adminInvitation]))->assertNotFound();
        }
        $this->get(route('platform.companies.administrators.index', $admin->company))->assertDontSee($employeeInvitation->email);
    }

    public function test_a_platform_account_cannot_be_invited(): void
    {
        $this->actingAsSuperAdmin();

        $this->post(route('platform.companies.administrators.store', $this->company()), ['email' => auth()->user()->email, 'valid_days' => 7])->assertSessionHasErrors('email');
    }

    public function test_a_company_admin_reaches_none_of_these_actions(): void
    {
        $admin = $this->member($this->company(), CompanyRole::CompanyAdmin);
        $colleague = $this->member($admin->company, CompanyRole::CompanyAdmin);
        $this->workIn($admin)->confirmPassword();

        $this->get(route('platform.companies.administrators.index', $admin->company))->assertNotFound();
        $this->post(route('platform.companies.administrators.store', $admin->company), ['email' => 'x@example.com', 'valid_days' => 7])->assertNotFound();
        foreach (['suspend', 'reactivate', 'revoke'] as $step) {
            $this->post(route('platform.companies.administrators.'.$step, [$admin->company, $colleague->public_id]))->assertNotFound();
        }

        $this->assertSame(['COMPANY_ADMIN'], $this->rolesOf($colleague));
        $this->assertSame(0, Invitation::query()->withoutGlobalScopes()->where('company_id', $admin->company_id)->count());
    }

    public function test_the_administrators_page_asks_for_the_password_when_it_is_long_ago(): void
    {
        $company = $this->company();
        $this->actingAs($this->superAdmin());

        $this->get(route('platform.companies.administrators.index', $company))->assertRedirect(route('password.confirm'));
        $this->post(route('platform.companies.administrators.store', $company), ['email' => 'x@example.com', 'valid_days' => 7])->assertRedirect(route('password.confirm'));
    }
}
