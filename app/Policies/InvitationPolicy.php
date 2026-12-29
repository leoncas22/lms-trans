<?php

namespace App\Policies;

use App\Enums\CompanyPermission;
use App\Models\Invitation;
use App\Models\User;
use App\Support\Tenancy\CompanyContext;
use Illuminate\Auth\Access\Response;

/** The company side. Platform pages use CompanyPolicy and see invitations of administrators only. */
final class InvitationPolicy
{
    public function __construct(private CompanyContext $context) {}

    public function viewAny(User $user): bool
    {
        return $this->context->permits($user, CompanyPermission::InviteMembers);
    }

    public function create(User $user): bool
    {
        return $this->context->permits($user, CompanyPermission::InviteMembers);
    }

    /** Resending and revoking. An invitation that makes someone an administrator belongs to the platform. */
    public function manage(User $user, Invitation $invitation): Response
    {
        if (! $this->context->covers($user, $invitation->company_id)) {
            return Response::denyAsNotFound();
        }

        return $this->context->allows($user, $invitation->company_id, CompanyPermission::InviteMembers) && ! $invitation->invitesAdmin()
            ? Response::allow()
            : Response::deny();
    }
}
