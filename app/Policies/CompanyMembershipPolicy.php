<?php

namespace App\Policies;

use App\Enums\BreakGlassArea;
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
        return ! $this->context->isEmpty()
            && $this->context->covers($user, $this->context->idOrFail())
            && ($this->context->hasRole(CompanyRole::CompanyAdmin) || $this->context->grantAllows(BreakGlassArea::People));
    }

    public function view(User $user, CompanyMembership $membership): Response
    {
        if (! $this->context->covers($user, $membership->company_id)) {
            return Response::denyAsNotFound();
        }

        return $membership->user_id === $user->id || $this->viewAny($user) ? Response::allow() : Response::deny();
    }

    public function suspend(User $user, CompanyMembership $membership): Response
    {
        return $this->changeStatus($user, $membership, MembershipStatus::Active);
    }

    public function reactivate(User $user, CompanyMembership $membership): Response
    {
        return $this->changeStatus($user, $membership, MembershipStatus::Suspended);
    }

    private function changeStatus(User $user, CompanyMembership $membership, MembershipStatus $from): Response
    {
        if (! $this->context->covers($user, $membership->company_id)) {
            return Response::denyAsNotFound();
        }

        return $this->context->isWritable()
            && $this->context->hasRole(CompanyRole::CompanyAdmin)
            && $membership->user_id !== $user->id
            && $membership->status === $from ? Response::allow() : Response::deny();
    }
}
