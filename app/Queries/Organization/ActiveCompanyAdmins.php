<?php

namespace App\Queries\Organization;

use App\Enums\CompanyRole;
use App\Enums\MembershipStatus;
use App\Enums\UserStatus;
use App\Models\CompanyMembership;
use App\Models\Scopes\CompanyScope;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/** The people who can act for a company right now. Platform code needs them without a company context. */
final class ActiveCompanyAdmins
{
    /**
     * @return Collection<int, User>
     */
    public function get(int $companyId): Collection
    {
        return $this->query($companyId)->with('user')->get()->pluck('user');
    }

    public function exist(int $companyId, ?int $exceptMembershipId = null): bool
    {
        return $this->query($companyId)
            ->when($exceptMembershipId !== null, fn (Builder $query) => $query->whereKeyNot($exceptMembershipId))
            ->exists();
    }

    /**
     * @return Builder<CompanyMembership>
     */
    private function query(int $companyId): Builder
    {
        return CompanyMembership::query()
            ->withoutGlobalScope(CompanyScope::class)
            ->where('company_id', $companyId)
            ->where('status', MembershipStatus::Active)
            ->where(fn (Builder $query) => $query->whereNull('expires_at')->orWhere('expires_at', '>', now()))
            ->whereHas('user', fn (Builder $user) => $user->where('status', UserStatus::Active))
            ->whereHas('roles', fn (Builder $roles) => $roles->withoutGlobalScope(CompanyScope::class)->where('role', CompanyRole::CompanyAdmin));
    }
}
