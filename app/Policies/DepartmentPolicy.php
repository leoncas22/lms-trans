<?php

namespace App\Policies;

use App\Enums\CompanyPermission;
use App\Models\Department;
use App\Models\User;
use App\Support\Tenancy\CompanyContext;
use Illuminate\Auth\Access\Response;

final class DepartmentPolicy
{
    public function __construct(private CompanyContext $context) {}

    public function viewAny(User $user): bool
    {
        return $this->context->permits($user, CompanyPermission::ManageDepartments);
    }

    public function create(User $user): bool
    {
        return $this->context->permits($user, CompanyPermission::ManageDepartments);
    }

    /** Editing, archiving and restoring. Deleting is not offered. */
    public function update(User $user, Department $department): Response
    {
        if (! $this->context->covers($user, $department->company_id)) {
            return Response::denyAsNotFound();
        }

        return $this->context->allows($user, $department->company_id, CompanyPermission::ManageDepartments) ? Response::allow() : Response::deny();
    }
}
