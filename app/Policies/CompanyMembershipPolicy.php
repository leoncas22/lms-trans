<?php

namespace App\Policies;

use App\Enums\BreakGlassArea;
use App\Enums\CompanyPermission;
use App\Enums\CompanyRole;
use App\Enums\MembershipStatus;
use App\Models\CompanyMembership;
use App\Models\User;
use App\Support\Tenancy\CompanyContext;
use Illuminate\Auth\Access\Response;

final class CompanyMembershipPolicy
{
    public function __construct(private CompanyContext $context) {}

    /** Trainers will see the learners of their own courses once courses exist. */
    public function viewAny(User $user): bool
    {
        return $this->context->permits($user, CompanyPermission::ViewMembers)
            || (! $this->context->isEmpty() && $this->context->covers($user, $this->context->idOrFail()) && $this->context->grantAllows(BreakGlassArea::People));
    }

    public function view(User $user, CompanyMembership $membership): Response
    {
        if (! $this->context->covers($user, $membership->company_id)) {
            return Response::denyAsNotFound();
        }

        return $membership->user_id === $user->id || $this->viewAny($user) ? Response::allow() : Response::deny();
    }

    /** Employment data only. The name, address and password of the account belong to the person. */
    public function update(User $user, CompanyMembership $membership): Response
    {
        return $this->answer($user, $membership, CompanyPermission::ManageMembers, $membership->status !== MembershipStatus::Ended);
    }

    /** Nobody changes their own roles. Which roles can be given is checked again by SyncMembershipRoles. */
    public function assignRoles(User $user, CompanyMembership $membership): Response
    {
        return $this->answer($user, $membership, CompanyPermission::AssignRoles, $membership->status !== MembershipStatus::Ended && $membership->user_id !== $user->id);
    }

    public function viewHistory(User $user, CompanyMembership $membership): Response
    {
        return $this->answer($user, $membership, CompanyPermission::ManageMembers);
    }

    public function suspend(User $user, CompanyMembership $membership): Response
    {
        return $this->changeStatus($user, $membership, MembershipStatus::Active);
    }

    public function reactivate(User $user, CompanyMembership $membership): Response
    {
        return $this->changeStatus($user, $membership, MembershipStatus::Suspended);
    }

    /** An administrator can be suspended or reactivated by a super admin only. */
    private function changeStatus(User $user, CompanyMembership $membership, MembershipStatus $from): Response
    {
        return $this->answer($user, $membership, CompanyPermission::ManageMembers, $membership->user_id !== $user->id
            && $membership->status === $from
            && ! $membership->hasRole(CompanyRole::CompanyAdmin));
    }

    private function answer(User $user, CompanyMembership $membership, CompanyPermission $permission, bool $condition = true): Response
    {
        if (! $this->context->covers($user, $membership->company_id)) {
            return Response::denyAsNotFound();
        }

        return $condition && $this->context->allows($user, $membership->company_id, $permission) ? Response::allow() : Response::deny();
    }
}
