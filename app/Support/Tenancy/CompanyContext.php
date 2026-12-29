<?php

namespace App\Support\Tenancy;

use App\Enums\BreakGlassArea;
use App\Enums\CompanyPermission;
use App\Enums\CompanyRole;
use App\Models\BreakGlassGrant;
use App\Models\Company;
use App\Models\CompanyMembership;
use App\Models\User;

/** The verified company of the current request. Registered as a scoped binding, so it never outlives one. */
final class CompanyContext
{
    private ?Company $company = null;

    private ?CompanyMembership $membership = null;

    private ?BreakGlassGrant $grant = null;

    /** The membership must come from MembershipResolver, which has already checked that it is usable. */
    public function enter(CompanyMembership $membership): void
    {
        $this->company = $membership->company;
        $this->membership = $membership;
        $this->grant = null;
    }

    public function enterReadOnly(Company $company, BreakGlassGrant $grant): void
    {
        $this->company = $company;
        $this->membership = null;
        $this->grant = $grant;
    }

    public function clear(): void
    {
        $this->company = $this->membership = $this->grant = null;
    }

    public function isEmpty(): bool
    {
        return $this->company === null;
    }

    public function company(): ?Company
    {
        return $this->company;
    }

    public function membership(): ?CompanyMembership
    {
        return $this->membership;
    }

    public function idOrFail(): int
    {
        MissingCompanyContext::throwIf($this->company === null);

        return $this->company->id;
    }

    public function isReadOnly(): bool
    {
        return $this->grant !== null;
    }

    public function grant(): ?BreakGlassGrant
    {
        return $this->grant;
    }

    public function grantAllows(BreakGlassArea $area): bool
    {
        return $this->grant?->allows($area) ?? false;
    }

    public function isWritable(): bool
    {
        return $this->membership !== null;
    }

    /** True only when the context belongs to this person and to the company of the record. */
    public function covers(User $user, int $companyId): bool
    {
        $owner = $this->membership?->user_id ?? $this->grant?->requested_by;

        return $this->company?->id === $companyId && $owner === $user->id;
    }

    public function hasRole(CompanyRole ...$roles): bool
    {
        return $this->membership?->hasRole(...$roles) ?? false;
    }

    /** A permission of the person's own membership. A break-glass grant never counts here. */
    public function allows(User $user, int $companyId, CompanyPermission $permission): bool
    {
        return $this->isWritable() && $this->covers($user, $companyId) && $this->membership->allows($permission);
    }

    /** The same question about the company of the current page, for lists and new records. */
    public function permits(User $user, CompanyPermission $permission): bool
    {
        return ! $this->isEmpty() && $this->allows($user, $this->idOrFail(), $permission);
    }
}
