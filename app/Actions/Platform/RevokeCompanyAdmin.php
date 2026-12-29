<?php

namespace App\Actions\Platform;

use App\Actions\Organization\SyncMembershipRoles;
use App\Enums\CompanyRole;
use App\Models\CompanyMembership;
use App\Models\CompanyMembershipRole;
use App\Models\User;
use App\Support\Tenancy\CompanyLock;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class RevokeCompanyAdmin
{
    public function __construct(private SyncMembershipRoles $syncRoles, private CompanyLock $lock) {}

    /**
     * Takes away the administrator role only. Someone without another role stays in the company as an employee.
     *
     * @throws ValidationException
     */
    public function handle(CompanyMembership $membership, User $actor): void
    {
        DB::transaction(function () use ($membership, $actor) {
            // Read under the lock: the roles on the page may have changed since it was opened.
            $membership = $this->lock->membership($membership);

            if (! $membership->hasRole(CompanyRole::CompanyAdmin)) {
                return;
            }

            $remaining = $membership->roles
                ->map(fn (CompanyMembershipRole $assigned) => $assigned->role)
                ->reject(fn (CompanyRole $role) => $role === CompanyRole::CompanyAdmin)
                ->values()->all();

            $this->syncRoles->handle($membership, $remaining === [] ? [CompanyRole::Employee] : $remaining, $actor);
        });
    }
}
