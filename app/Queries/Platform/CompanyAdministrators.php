<?php

namespace App\Queries\Platform;

use App\Enums\CompanyRole;
use App\Models\Company;
use App\Models\CompanyMembership;
use App\Models\Invitation;
use App\Models\Scopes\CompanyScope;
use Illuminate\Database\Eloquent\Builder;

/**
 * What the platform may know about the people of a company without break-glass access: its administrators and
 * the invitations that make someone an administrator. Other members and invitations are never found here.
 */
final class CompanyAdministrators
{
    /**
     * @return Builder<CompanyMembership>
     */
    public function memberships(Company $company): Builder
    {
        return CompanyMembership::query()
            ->withoutGlobalScope(CompanyScope::class)
            ->where('company_id', $company->id)
            ->whereHas('roles', fn (Builder $roles) => $roles->withoutGlobalScope(CompanyScope::class)->where('role', CompanyRole::CompanyAdmin))
            ->with(['user', 'roles' => fn ($roles) => $roles->withoutGlobalScope(CompanyScope::class)]);
    }

    /**
     * @return Builder<Invitation>
     */
    public function invitations(Company $company): Builder
    {
        return Invitation::query()
            ->withoutGlobalScope(CompanyScope::class)
            ->where('company_id', $company->id)
            ->whereHas('roles', fn (Builder $roles) => $roles->withoutGlobalScope(CompanyScope::class)->where('role', CompanyRole::CompanyAdmin))
            ->with(['inviter', 'roles' => fn ($roles) => $roles->withoutGlobalScope(CompanyScope::class)]);
    }
}
