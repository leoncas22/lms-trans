<?php

namespace App\Support\Tenancy;

use App\Enums\CompanyStatus;
use App\Enums\MembershipStatus;
use App\Models\CompanyMembership;
use App\Models\Scopes\CompanyScope;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * Reads memberships before a company is selected, so without the company scope. Every query is limited to one
 * person and to memberships that give access right now.
 */
final class MembershipResolver
{
    /**
     * @return Collection<int, CompanyMembership> the last company used comes first
     */
    public function usable(User $user): Collection
    {
        return $this->query($user)->get()->sortBy([
            fn (CompanyMembership $a, CompanyMembership $b) => ($b->company_id === $user->last_company_id) <=> ($a->company_id === $user->last_company_id),
            fn (CompanyMembership $a, CompanyMembership $b) => Str::lower($a->company->name) <=> Str::lower($b->company->name),
        ])->values();
    }

    public function forCompany(User $user, string $companyPublicId): ?CompanyMembership
    {
        return $this->query($user)
            ->whereHas('company', fn (Builder $company) => $company->where('public_id', $companyPublicId))
            ->first();
    }

    /**
     * @return Builder<CompanyMembership>
     */
    private function query(User $user): Builder
    {
        return CompanyMembership::query()
            ->withoutGlobalScope(CompanyScope::class)
            ->where('user_id', $user->id)
            ->where('status', MembershipStatus::Active)
            ->where(fn (Builder $query) => $query->whereNull('expires_at')->orWhere('expires_at', '>', now()))
            ->whereHas('company', fn (Builder $company) => $company->where('status', CompanyStatus::Active))
            ->whereHas('roles', fn (Builder $roles) => $roles->withoutGlobalScope(CompanyScope::class))
            ->when($user->isSuperAdmin(), fn (Builder $query) => $query->whereRaw('1 = 0'))
            ->with(['company', 'user', 'roles' => fn ($roles) => $roles->withoutGlobalScope(CompanyScope::class)]);
    }
}
