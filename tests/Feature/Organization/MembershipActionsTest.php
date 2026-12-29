<?php

namespace Tests\Feature\Organization;

use App\Actions\Organization\CreateMembership;
use App\Actions\Organization\ReactivateMembership;
use App\Actions\Organization\SuspendMembership;
use App\Actions\Organization\SyncMembershipRoles;
use App\Enums\AuditEvent;
use App\Enums\CompanyRole;
use App\Enums\MembershipStatus;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Validation\ValidationException;
use Tests\Concerns\CreatesIdentities;
use Tests\TestCase;

class MembershipActionsTest extends TestCase
{
    use CreatesIdentities, DatabaseTransactions;

    public function test_a_membership_can_hold_several_roles(): void
    {
        $company = $this->company();
        $admin = $this->member($company, CompanyRole::CompanyAdmin);

        $membership = app(CreateMembership::class)->handle($company, User::factory()->create(), [CompanyRole::Trainer, CompanyRole::Employee], $admin->user);

        $this->enterContext($membership);
        $this->assertTrue($membership->fresh()->hasRole(CompanyRole::Trainer));
        $this->assertTrue($membership->fresh()->hasRole(CompanyRole::Employee));
        $this->assertFalse($membership->fresh()->hasRole(CompanyRole::CompanyAdmin));
        $this->assertDatabaseHas('audit_logs', ['event' => AuditEvent::MembershipCreated->value, 'company_id' => $company->id, 'subject_id' => $membership->id]);
    }

    public function test_a_second_membership_in_the_same_company_is_refused(): void
    {
        $membership = $this->member($this->company());

        $this->expectException(ValidationException::class);
        app(CreateMembership::class)->handle($membership->company, $membership->user, [CompanyRole::Trainer], null);
    }

    public function test_a_platform_account_and_an_empty_role_list_are_refused(): void
    {
        $company = $this->company();

        foreach ([[$this->superAdmin(), [CompanyRole::CompanyAdmin]], [User::factory()->create(), []]] as [$user, $roles]) {
            try {
                app(CreateMembership::class)->handle($company, $user, $roles, null);
                $this->fail('The membership was created.');
            } catch (ValidationException) {
                $this->assertDatabaseMissing('company_memberships', ['user_id' => $user->id]);
            }
        }
    }

    public function test_roles_are_replaced_and_the_change_is_recorded(): void
    {
        $admin = $this->member($this->company(), CompanyRole::CompanyAdmin);
        $member = $this->member($admin->company, [CompanyRole::Trainer, CompanyRole::Employee]);
        $this->enterContext($admin);

        app(SyncMembershipRoles::class)->handle($member, [CompanyRole::Employee], $admin->user);

        $this->assertFalse($member->fresh()->hasRole(CompanyRole::Trainer));
        $this->assertTrue($member->fresh()->hasRole(CompanyRole::Employee));
        $this->assertDatabaseHas('audit_logs', ['event' => AuditEvent::MembershipRolesChanged->value, 'subject_id' => $member->id]);
    }

    public function test_the_last_company_admin_can_be_neither_suspended_nor_demoted(): void
    {
        $admin = $this->member($this->company(), CompanyRole::CompanyAdmin);
        $second = $this->member($admin->company, CompanyRole::CompanyAdmin);
        $second->user->forceFill(['status' => 'LOCKED'])->save();
        $this->enterContext($admin);

        foreach ([
            fn () => app(SuspendMembership::class)->handle($admin, $second->user),
            fn () => app(SyncMembershipRoles::class)->handle($admin, [CompanyRole::Employee], $second->user),
        ] as $attempt) {
            try {
                $attempt();
                $this->fail('The last admin was removed.');
            } catch (ValidationException) {
                $this->assertTrue($admin->fresh()->hasRole(CompanyRole::CompanyAdmin));
                $this->assertSame(MembershipStatus::Active, $admin->fresh()->status);
            }
        }
    }

    public function test_suspension_and_reactivation_are_recorded_and_do_not_touch_the_other_company(): void
    {
        $admin = $this->member($this->company('PT Contoh A'), CompanyRole::CompanyAdmin);
        $member = $this->member($admin->company);
        $elsewhere = $this->member($this->company('PT Contoh B'), CompanyRole::Employee, $member->user);
        $context = $this->enterContext($admin);

        app(SuspendMembership::class)->handle($member, $admin->user);
        $this->assertSame(MembershipStatus::Suspended, $member->fresh()->status);
        app(ReactivateMembership::class)->handle($member, $admin->user);
        $this->assertSame(MembershipStatus::Active, $member->fresh()->status);

        foreach ([AuditEvent::MembershipSuspended, AuditEvent::MembershipReactivated] as $event) {
            $this->assertDatabaseHas('audit_logs', ['event' => $event->value, 'company_id' => $admin->company_id, 'subject_id' => $member->id, 'actor_id' => $admin->user_id]);
        }
        $context->enter($elsewhere);
        $this->assertSame(MembershipStatus::Active, $elsewhere->fresh()->status);
    }
}
