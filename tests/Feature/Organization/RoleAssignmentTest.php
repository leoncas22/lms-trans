<?php

namespace Tests\Feature\Organization;

use App\Actions\Organization\SyncMembershipRoles;
use App\Enums\AuditEvent;
use App\Enums\CompanyPermission;
use App\Enums\CompanyRole;
use App\Models\CompanyMembership;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;
use Illuminate\Validation\ValidationException;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Concerns\CreatesIdentities;
use Tests\TestCase;

class RoleAssignmentTest extends TestCase
{
    use CreatesIdentities, DatabaseTransactions;

    private CompanyMembership $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = $this->member($this->company('PT Contoh A'), CompanyRole::CompanyAdmin);
    }

    /**
     * @return list<string>
     */
    private function rolesOf(CompanyMembership $membership): array
    {
        return DB::table('company_membership_roles')->where('company_membership_id', $membership->id)->orderBy('role')->pluck('role')->all();
    }

    private function assign(CompanyMembership $member, mixed $roles): TestResponse
    {
        return $this->put(route('company.members.roles.update', [$this->admin->company, $member]), ['roles' => $roles]);
    }

    public function test_an_admin_assigns_and_revokes_several_roles(): void
    {
        $member = $this->member($this->admin->company);
        $this->workIn($this->admin)->confirmPassword();

        $this->assign($member, ['TRAINER', 'EMPLOYEE'])->assertSessionHasNoErrors()->assertRedirect(route('company.members.show', [$this->admin->company, $member]));
        $this->assertSame(['EMPLOYEE', 'TRAINER'], $this->rolesOf($member));
        $this->assign($member, ['TRAINER'])->assertSessionHasNoErrors();
        $this->assertSame(['TRAINER'], $this->rolesOf($member));
        $this->assign($member, [])->assertSessionHasErrors('roles');

        $this->assertSame(2, $this->admin->company->auditEntries()->where('event', AuditEvent::MembershipRolesChanged)->count());
    }

    #[TestWith(['COMPANY_ADMIN'])]
    #[TestWith(['SUPER_ADMIN'])]
    #[TestWith(['ANYTHING'])]
    public function test_an_admin_cannot_give_a_role_beyond_their_authority(string $role): void
    {
        $member = $this->member($this->admin->company);
        $this->workIn($this->admin)->confirmPassword();

        $this->assign($member, ['EMPLOYEE', $role])->assertSessionHasErrors();

        $this->assertSame(['EMPLOYEE'], $this->rolesOf($member));
        $this->assertFalse($member->user->isSuperAdmin());
    }

    public function test_an_admin_cannot_change_their_own_roles(): void
    {
        $this->member($this->admin->company, CompanyRole::CompanyAdmin);
        $this->workIn($this->admin)->confirmPassword();

        $this->get(route('company.members.roles.edit', [$this->admin->company, $this->admin]))->assertForbidden();
        $this->assign($this->admin, ['TRAINER'])->assertForbidden();

        $this->assertSame(['COMPANY_ADMIN'], $this->rolesOf($this->admin));
    }

    public function test_another_admin_keeps_the_admin_role_when_other_roles_change(): void
    {
        $otherAdmin = $this->member($this->admin->company, CompanyRole::CompanyAdmin);
        $this->workIn($this->admin)->confirmPassword();

        $this->assign($otherAdmin, ['TRAINER'])->assertSessionHasNoErrors();
        $this->assertSame(['COMPANY_ADMIN', 'TRAINER'], $this->rolesOf($otherAdmin));
        $this->assign($otherAdmin, [])->assertSessionHasNoErrors();
        $this->assertSame(['COMPANY_ADMIN'], $this->rolesOf($otherAdmin));
    }

    public function test_the_action_itself_refuses_escalation_whatever_the_page_checked(): void
    {
        $member = $this->member($this->admin->company);
        $otherAdmin = $this->member($this->admin->company, CompanyRole::CompanyAdmin);
        $this->enterContext($this->admin);

        foreach ([[$member, [CompanyRole::CompanyAdmin]], [$otherAdmin, [CompanyRole::Employee]], [$this->admin, [CompanyRole::CompanyAdmin, CompanyRole::Trainer]]] as [$target, $roles]) {
            $before = $this->rolesOf($target);
            try {
                app(SyncMembershipRoles::class)->handle($target, $roles, $this->admin->user);
                $this->fail('The roles were changed.');
            } catch (ValidationException) {
                $this->assertSame($before, $this->rolesOf($target));
            }
        }
    }

    public function test_a_role_change_needs_a_recent_password(): void
    {
        $member = $this->member($this->admin->company);
        $this->workIn($this->admin);

        $this->get(route('company.members.roles.edit', [$this->admin->company, $member]))->assertRedirect(route('password.confirm'));
        $this->assign($member, ['TRAINER'])->assertRedirect(route('password.confirm'));

        $this->assertSame(['EMPLOYEE'], $this->rolesOf($member));
    }

    public function test_a_new_role_works_at_once_and_a_lost_one_stops_at_once(): void
    {
        $member = $this->member($this->admin->company, [CompanyRole::CompanyAdmin, CompanyRole::Employee]);
        $this->workIn($member)->get(route('company.members.index', $member->company))->assertOk();

        DB::table('company_membership_roles')->where('company_membership_id', $member->id)->where('role', 'COMPANY_ADMIN')->delete();

        $this->get(route('company.members.index', $member->company))->assertForbidden();
    }

    public function test_permissions_add_up_and_nothing_is_allowed_by_default(): void
    {
        $this->assertEqualsCanonicalizing(CompanyPermission::cases(), $this->admin->permissions()->all());
        $both = $this->member($this->admin->company, [CompanyRole::Trainer, CompanyRole::Employee]);
        $this->assertSame([CompanyPermission::ViewOwnMembership], $both->permissions()->all());

        $both->setRelation('roles', $both->newCollection());
        $this->assertSame([], $both->permissions()->all());
    }
}
