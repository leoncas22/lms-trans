<?php

namespace App\Actions\Organization;

use App\Models\User;
use Illuminate\Validation\ValidationException;

/** The rights of a company administrator are given, paused and taken away by a super admin only. */
final class EnsureActorManagesAdmins
{
    /**
     * @throws ValidationException
     */
    public function handle(User $actor): void
    {
        if (! $actor->isSuperAdmin()) {
            throw ValidationException::withMessages(['roles' => __('companies.errors.admin_role_reserved')]);
        }
    }
}
