<?php

namespace App\Actions\Organization;

use App\Enums\AuditEvent;
use App\Enums\CatalogStatus;
use App\Enums\CompanyRole;
use App\Enums\InvitationState;
use App\Enums\MembershipStatus;
use App\Models\CompanyMembership;
use App\Models\CompanyMembershipRole;
use App\Models\Department;
use App\Models\Invitation;
use App\Models\InvitationRole;
use App\Models\Position;
use App\Models\Scopes\CompanyScope;
use App\Models\User;
use App\Support\Audit\AuditLogger;
use App\Support\Tenancy\CompanyLock;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * The only way an account or a membership comes into being. Everything happens in one transaction that holds
 * the lock on the company and the invitation, so a link used twice at the same moment works once.
 */
final class AcceptInvitation
{
    public function __construct(private CreateMembership $createMembership, private CompanyLock $lock, private AuditLogger $audit) {}

    /**
     * @throws ValidationException
     */
    public function withAccount(Invitation $invitation, User $user): CompanyMembership
    {
        return DB::transaction(fn () => $this->join($this->locked($invitation), $user));
    }

    /**
     * The link was sent to the address, so whoever opens it has shown that the address is theirs.
     *
     * @throws ValidationException
     */
    public function withNewAccount(Invitation $invitation, string $name, #[\SensitiveParameter] string $password): User
    {
        return DB::transaction(function () use ($invitation, $name, $password) {
            $invitation = $this->locked($invitation);

            if (User::query()->where('email', $invitation->email)->exists()) {
                $this->refuse('account_exists');
            }

            $user = new User(['name' => $name, 'email' => $invitation->email, 'password' => $password]);
            $user->forceFill(['email_verified_at' => now()])->save();
            $this->audit->record(AuditEvent::AccountCreated, $user, subject: $user);
            $this->join($invitation, $user);

            return $user;
        });
    }

    private function join(Invitation $invitation, User $user): CompanyMembership
    {
        if (strtolower($user->email) !== $invitation->email) {
            $this->refuse('other_account');
        }

        if ($user->isSuperAdmin()) {
            $this->refuse('platform_account');
        }

        if ($user->email_verified_at === null) {
            $user->forceFill(['email_verified_at' => now()])->save();
            $this->audit->record(AuditEvent::EmailVerified, $user, subject: $user);
        }

        $roles = $invitation->roles->map(fn (InvitationRole $invited) => $invited->role)->all();
        $membership = CompanyMembership::query()->withoutGlobalScope(CompanyScope::class)
            ->where('company_id', $invitation->company_id)->where('user_id', $user->id)
            ->with(['roles' => fn ($query) => $query->withoutGlobalScope(CompanyScope::class)])
            ->first();

        if ($membership?->status === MembershipStatus::Suspended) {
            $this->refuse('suspended_member');
        }

        if ($membership === null) {
            $membership = $this->createMembership->handle($invitation->company, $user, $roles, $invitation->inviter);
            $this->applyEmployment($membership, $invitation);
        } elseif ($membership->isOver()) {
            $this->restart($membership, $roles, $invitation);
            $this->applyEmployment($membership, $invitation);
        } else {
            $this->addRoles($membership, $roles, $invitation);
        }

        $invitation->forceFill(['accepted_at' => now(), 'accepted_by' => $user->id])->save();
        $this->audit->record(AuditEvent::InvitationAccepted, $user, $invitation->company_id, $invitation);

        return $membership;
    }

    /**
     * A person who comes back starts with the invited roles only. Old rights do not return.
     *
     * @param  list<CompanyRole>  $roles
     */
    private function restart(CompanyMembership $membership, array $roles, Invitation $invitation): void
    {
        $before = $this->roleValues($membership);
        $membership->roles->each->delete();
        $membership->setRelation('roles', $membership->newCollection());
        $membership->forceFill([
            'status' => MembershipStatus::Active, 'joined_at' => now(), 'expires_at' => null, 'suspended_at' => null, 'ended_at' => null,
        ])->save();
        $this->audit->record(AuditEvent::MembershipReactivated, $invitation->inviter, $membership->company_id, $membership);
        $this->grant($membership, $roles, $before, $invitation);
    }

    /**
     * @param  list<CompanyRole>  $roles
     */
    private function addRoles(CompanyMembership $membership, array $roles, Invitation $invitation): void
    {
        $this->grant($membership, $roles, $this->roleValues($membership), $invitation);
    }

    /**
     * @param  list<CompanyRole>  $roles
     * @param  list<string>  $before
     */
    private function grant(CompanyMembership $membership, array $roles, array $before, Invitation $invitation): void
    {
        foreach ($roles as $role) {
            if (! $membership->hasRole($role)) {
                $membership->roles->push(CompanyMembershipRole::query()->forceCreate([
                    'company_id' => $membership->company_id,
                    'company_membership_id' => $membership->id,
                    'role' => $role,
                    'granted_by' => $invitation->invited_by,
                ]));
            }
        }

        $after = $this->roleValues($membership);

        if ($before !== $after) {
            $this->audit->record(AuditEvent::MembershipRolesChanged, $invitation->inviter, $membership->company_id, $membership, ['before' => $before, 'after' => $after]);
        }
    }

    /** Things may have changed since the invitation was sent. What no longer fits is left empty for the admin. */
    private function applyEmployment(CompanyMembership $membership, Invitation $invitation): void
    {
        $isActive = fn (string $model, ?int $id) => $id !== null && $model::query()->withoutGlobalScope(CompanyScope::class)
            ->where('company_id', $invitation->company_id)->where('status', CatalogStatus::Active)->whereKey($id)->exists();
        $numberIsTaken = $invitation->employee_number !== null && CompanyMembership::query()->withoutGlobalScope(CompanyScope::class)
            ->where('company_id', $invitation->company_id)->whereKeyNot($membership->id)->where('employee_number', $invitation->employee_number)->exists();

        $membership->forceFill(array_filter([
            'display_name' => $invitation->display_name,
            'employee_number' => $numberIsTaken ? null : $invitation->employee_number,
            'department_id' => $isActive(Department::class, $invitation->department_id) ? $invitation->department_id : null,
            'position_id' => $isActive(Position::class, $invitation->position_id) ? $invitation->position_id : null,
        ], fn (mixed $value) => $value !== null))->save();
    }

    /**
     * @throws ValidationException
     */
    private function locked(Invitation $invitation): Invitation
    {
        $tokenHash = $invitation->token_hash;
        $invitation = $this->lock->invitation($invitation);

        // A new link may have been sent since the page was opened.
        if ($invitation->state() !== InvitationState::Pending || ! hash_equals($invitation->token_hash, $tokenHash)) {
            $this->refuse('not_usable');
        }

        if (! $invitation->company->isActive()) {
            $this->refuse('company_inactive');
        }

        return $invitation;
    }

    /**
     * @return list<string>
     */
    private function roleValues(CompanyMembership $membership): array
    {
        return $membership->roles->map(fn (CompanyMembershipRole $assigned) => $assigned->role->value)->sort()->values()->all();
    }

    /**
     * @throws ValidationException
     */
    private function refuse(string $reason): never
    {
        throw ValidationException::withMessages(['invitation' => __('invitations.accept.errors.'.$reason)]);
    }
}
