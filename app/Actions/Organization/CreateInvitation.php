<?php

namespace App\Actions\Organization;

use App\Enums\AuditEvent;
use App\Enums\CompanyRole;
use App\Enums\InvitationState;
use App\Enums\MembershipStatus;
use App\Models\Company;
use App\Models\CompanyMembership;
use App\Models\Invitation;
use App\Models\InvitationRole;
use App\Models\Scopes\CompanyScope;
use App\Models\User;
use App\Notifications\Organization\InvitationLink;
use App\Support\Audit\AuditLogger;
use App\Support\Tenancy\CompanyLock;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final class CreateInvitation
{
    public function __construct(
        private EnsureActorManagesAdmins $ensureActorManagesAdmins,
        private EnsurePlacementIsActive $ensurePlacementIsActive,
        private CompanyLock $lock,
        private AuditLogger $audit,
    ) {}

    /**
     * The token exists only in the email. The database keeps its hash.
     *
     * @param  list<CompanyRole>  $roles
     * @param  array{display_name?: ?string, employee_number?: ?string, department_id?: ?int, position_id?: ?int}  $employment
     *
     * @throws AuthorizationException
     * @throws ValidationException
     */
    public function handle(Company $company, User $actor, string $email, array $roles, int $validDays = Invitation::MAX_VALID_DAYS, array $employment = []): Invitation
    {
        $email = Str::lower($email);

        if ($roles === []) {
            throw ValidationException::withMessages(['roles' => __('companies.errors.role_required')]);
        }

        if (in_array(CompanyRole::CompanyAdmin, $roles, true)) {
            $this->ensureActorManagesAdmins->handle($actor);
        }

        return DB::transaction(function () use ($company, $actor, $email, $roles, $validDays, $employment) {
            $company = $this->lock->company($company->id);

            // A security lock revokes the invitations of the account. None may be added after that.
            // The row is locked, because a super admin's account can be locked without a lock on this company.
            if (! User::query()->sharedLock()->findOrFail($actor->id)->canSignIn()) {
                throw new AuthorizationException;
            }

            $this->ensureInvitable($company, $actor, $email, $roles);
            $this->ensurePlacementIsActive->handle($employment);

            $token = Str::random(64);
            $invitation = Invitation::query()->forceCreate([
                ...$employment,
                'company_id' => $company->id,
                'email' => $email,
                'token_hash' => Invitation::hashToken($token),
                'valid_days' => $validDays,
                'sent_at' => now(),
                'expires_at' => now()->addDays($validDays),
                'invited_by' => $actor->id,
            ]);

            foreach (array_unique($roles, SORT_REGULAR) as $role) {
                InvitationRole::query()->forceCreate(['company_id' => $company->id, 'invitation_id' => $invitation->id, 'role' => $role]);
            }

            $this->audit->record(AuditEvent::InvitationCreated, $actor, $company->id, $invitation, [
                'roles' => ['before' => [], 'after' => array_column($roles, 'value')],
            ]);
            InvitationLink::send($invitation, $company, $token);

            return $invitation;
        });
    }

    /**
     * @param  list<CompanyRole>  $roles
     *
     * @throws ValidationException
     */
    private function ensureInvitable(Company $company, User $actor, string $email, array $roles): void
    {
        $refuse = fn (string $reason) => throw ValidationException::withMessages(['email' => __('invitations.errors.'.$reason)]);

        if (! $company->isActive()) {
            $refuse('company_inactive');
        }

        $openInvitation = Invitation::query()->withoutGlobalScope(CompanyScope::class)
            ->where('company_id', $company->id)->where('email', $email)->inState(InvitationState::Pending);

        if ($openInvitation->exists()) {
            $refuse('already_invited');
        }

        $account = User::query()->firstWhere('email', $email);

        if ($account === null) {
            return;
        }

        // A company admin is not told that an address belongs to the platform. Such an invitation cannot be accepted.
        if ($account->isSuperAdmin() && $actor->isSuperAdmin()) {
            $refuse('platform_account');
        }

        $membership = CompanyMembership::query()->withoutGlobalScope(CompanyScope::class)
            ->with(['roles' => fn ($query) => $query->withoutGlobalScope(CompanyScope::class)])
            ->where('company_id', $company->id)->where('user_id', $account->id)->first();

        if ($membership === null || $membership->isOver()) {
            return;
        }

        if ($membership->status === MembershipStatus::Suspended) {
            $refuse('suspended_member');
        }

        // Someone who already works here can only gain the administrator role this way.
        if (! in_array(CompanyRole::CompanyAdmin, $roles, true) || $membership->hasRole(CompanyRole::CompanyAdmin)) {
            $refuse('already_member');
        }
    }
}
