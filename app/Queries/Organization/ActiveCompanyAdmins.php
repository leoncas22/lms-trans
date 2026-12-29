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
        return $this->query([$companyId])->with('user')->get()->pluck('user');
    }

    public function exist(int $companyId, ?int $exceptMembershipId = null): bool
    {
        return $this->query([$companyId])
            ->when($exceptMembershipId !== null, fn (Builder $query) => $query->whereKeyNot($exceptMembershipId))
            ->exists();
    }

    /**
     * @param  list<int>  $companyIds
     * @return list<int> the companies among them that have at least one administrator who can act
     */
    public function companiesWith(array $companyIds): array
    {
        return $this->query($companyIds)->distinct()->pluck('company_id')->all();
    }

    /**
     * The memberships in which this person is the only one who can administer the company, by company name.
     * Suspended and archived companies count too: they need an administrator when they are used again.
     *
     * @return Collection<int, CompanyMembership>
     */
    public function soleMembershipsOf(User $user): Collection
    {
        $companyIds = CompanyMembership::query()->withoutGlobalScope(CompanyScope::class)->where('user_id', $user->id)->pluck('company_id')->all();
        $shared = $this->query($companyIds)->where('user_id', '!=', $user->id)->distinct()->pluck('company_id');

        return $this->query($companyIds)->where('user_id', $user->id)->whereNotIn('company_id', $shared)
            ->with('company')->get()->toBase()
            ->sortBy(fn (CompanyMembership $membership) => $membership->company->name)->values();
    }

    /**
     * @param  list<int>  $companyIds
     * @return Builder<CompanyMembership>
     */
    private function query(array $companyIds): Builder
    {
        return CompanyMembership::query()
            ->withoutGlobalScope(CompanyScope::class)
            ->whereIn('company_id', $companyIds)
            ->where('status', MembershipStatus::Active)
            ->where(fn (Builder $query) => $query->whereNull('expires_at')->orWhere('expires_at', '>', now()))
            ->whereHas('user', fn (Builder $user) => $user->where('status', UserStatus::Active)->whereNull('password_reset_required_at'))
            ->whereHas('roles', fn (Builder $roles) => $roles->withoutGlobalScope(CompanyScope::class)->where('role', CompanyRole::CompanyAdmin));
    }
}
