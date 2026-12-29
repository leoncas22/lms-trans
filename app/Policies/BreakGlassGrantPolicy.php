<?php

namespace App\Policies;

use App\Enums\BreakGlassState;
use App\Enums\CompanyRole;
use App\Models\BreakGlassGrant;
use App\Models\User;
use App\Queries\Organization\ActiveCompanyAdmins;
use App\Support\Tenancy\CompanyContext;
use Illuminate\Auth\Access\Response;

/** Used from two sides: super admins on platform pages, and admins of the company concerned on its own pages. */
final class BreakGlassGrantPolicy
{
    public function __construct(private CompanyContext $context, private ActiveCompanyAdmins $companyAdmins) {}

    public function viewAny(User $user): bool
    {
        return $user->isSuperAdmin()
            || (! $this->context->isEmpty() && $this->actsForCompany($user, $this->context->idOrFail()));
    }

    public function create(User $user): bool
    {
        return $user->isSuperAdmin();
    }

    public function view(User $user, BreakGlassGrant $grant): Response
    {
        return $this->answer($user, $grant, $user->isSuperAdmin() || $this->actsForCompany($user, $grant->company_id));
    }

    /** The company decides. Another super admin may do so only when the company has no active admin. */
    public function decide(User $user, BreakGlassGrant $grant): Response
    {
        return $this->answer($user, $grant, $grant->requested_by !== $user->id
            && $grant->state() === BreakGlassState::Requested
            && ($this->actsForCompany($user, $grant->company_id)
                || ($user->isSuperAdmin() && ! $this->companyAdmins->exist($grant->company_id))));
    }

    public function start(User $user, BreakGlassGrant $grant): Response
    {
        return $this->answer($user, $grant, $user->isSuperAdmin()
            && $grant->requested_by === $user->id
            && $grant->state() === BreakGlassState::Approved);
    }

    public function end(User $user, BreakGlassGrant $grant): Response
    {
        return $this->answer($user, $grant, $grant->requested_by === $user->id && $grant->state() === BreakGlassState::Active);
    }

    public function revoke(User $user, BreakGlassGrant $grant): Response
    {
        return $this->answer($user, $grant, in_array($grant->state(), [BreakGlassState::Approved, BreakGlassState::Active], true)
            && $grant->requested_by !== $user->id
            && ($user->isSuperAdmin() || $this->actsForCompany($user, $grant->company_id)));
    }

    /** An emergency is reviewed after it ended, by someone other than the person who used it. */
    public function review(User $user, BreakGlassGrant $grant): Response
    {
        return $this->answer($user, $grant, $grant->needsReview()
            && $grant->state() !== BreakGlassState::Active
            && $grant->requested_by !== $user->id
            && ($user->isSuperAdmin() || $this->actsForCompany($user, $grant->company_id)));
    }

    private function actsForCompany(User $user, int $companyId): bool
    {
        return $this->context->isWritable()
            && $this->context->covers($user, $companyId)
            && $this->context->hasRole(CompanyRole::CompanyAdmin);
    }

    /** Someone from another company must not learn that the request exists. */
    private function answer(User $user, BreakGlassGrant $grant, bool $allowed): Response
    {
        if ($allowed) {
            return Response::allow();
        }

        return $user->isSuperAdmin() || $this->context->covers($user, $grant->company_id)
            ? Response::deny()
            : Response::denyAsNotFound();
    }
}
