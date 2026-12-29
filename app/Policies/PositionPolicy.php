<?php

namespace App\Policies;

use App\Enums\CompanyPermission;
use App\Models\Position;
use App\Models\User;
use App\Support\Tenancy\CompanyContext;
use Illuminate\Auth\Access\Response;

final class PositionPolicy
{
    public function __construct(private CompanyContext $context) {}

    public function viewAny(User $user): bool
    {
        return $this->context->permits($user, CompanyPermission::ManagePositions);
    }

    public function create(User $user): bool
    {
        return $this->context->permits($user, CompanyPermission::ManagePositions);
    }

    /** Editing, archiving and restoring. Deleting is not offered. */
    public function update(User $user, Position $position): Response
    {
        if (! $this->context->covers($user, $position->company_id)) {
            return Response::denyAsNotFound();
        }

        return $this->context->allows($user, $position->company_id, CompanyPermission::ManagePositions) ? Response::allow() : Response::deny();
    }
}
