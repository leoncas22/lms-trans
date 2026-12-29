<?php

namespace App\Policies;

use App\Models\Company;
use App\Models\User;

/** Companies are managed on the platform only. This says nothing about the data inside a company. */
final class CompanyPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isSuperAdmin();
    }

    public function create(User $user): bool
    {
        return $user->isSuperAdmin();
    }

    public function view(User $user, Company $company): bool
    {
        return $user->isSuperAdmin();
    }

    public function update(User $user, Company $company): bool
    {
        return $user->isSuperAdmin();
    }

    public function changeStatus(User $user, Company $company): bool
    {
        return $user->isSuperAdmin();
    }

    public function manageAdministrators(User $user, Company $company): bool
    {
        return $user->isSuperAdmin();
    }
}
