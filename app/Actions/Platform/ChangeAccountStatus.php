<?php

namespace App\Actions\Platform;

use App\Actions\Account\RevokeSessions;
use App\Actions\Organization\RevokeInvitation;
use App\Enums\AuditEvent;
use App\Enums\LockClassification;
use App\Enums\LockType;
use App\Enums\UserStatus;
use App\Models\CompanyMembership;
use App\Models\Scopes\CompanyScope;
use App\Models\User;
use App\Notifications\Platform\AdministratorLockedNotice;
use App\Queries\Organization\ActiveCompanyAdmins;
use App\Queries\Platform\AccountLocks;
use App\Support\Audit\AuditLogger;
use App\Support\Tenancy\CompanyLock;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

final class ChangeAccountStatus
{
    public const MIN_REASON = 10;

    public const MAX_REASON = 1000;

    public function __construct(
        private RevokeSessions $revokeSessions,
        private RevokeInvitation $revokeInvitation,
        private ActiveCompanyAdmins $activeAdmins,
        private AccountLocks $accountLocks,
        private CompanyLock $lock,
        private AuditLogger $audit,
    ) {}

    /**
     * Blocks the person in every company, from their next request. Decision 14: this is allowed even when a
     * company then has no active administrator, but only if the super admin confirmed exactly those companies.
     *
     * The companies are locked first, so nobody removes another administrator there while still counting on
     * this one, and the list is worked out again under those locks.
     *
     * Decision 15: a security lock also revokes the open invitations the account sent and asks for a new password
     * after unlocking. The super admin says whether it is one. A lock that affects a company always is.
     * Accepting an invitation locks its company too, so each one ends up either accepted or revoked.
     *
     * @param  list<string>  $confirmedCompanies  public identifiers of the companies named in the warning
     *
     * @throws AffectedCompaniesChanged
     * @throws ValidationException
     */
    public function lock(User $account, User $actor, LockType $type, string $reason, array $confirmedCompanies): void
    {
        $reason = trim($reason);

        if ($reason === '') {
            throw ValidationException::withMessages(['reason' => __('validation.required', ['attribute' => __('platform.accounts.reason')])]);
        }

        $companyIds = $this->companiesToLock($account);

        DB::transaction(function () use ($account, $actor, $type, $reason, $confirmedCompanies, $companyIds) {
            $this->lock->companies($companyIds);
            [$account, $actor] = $this->lockedAccounts($account, $actor);
            Gate::forUser($actor)->authorize('lock', $account);

            $affected = $this->activeAdmins->soleMembershipsOf($account);
            $this->ensureConfirmed($affected, $confirmedCompanies);

            $type = $affected->isEmpty() ? $type : LockType::Security;
            $revoked = 0;

            if ($type === LockType::Security) {
                $revoked = $this->revokeInvitation->allSentBy($account, $companyIds, $actor);

                if ($revoked === null) {
                    throw new AffectedCompaniesChanged;
                }

                $account->forceFill(['password_reset_required_at' => now()]);
            }

            $this->shutOut($account, $actor);
            $this->recordLock($account, $actor, $type, $reason, $affected, $revoked);
        });
    }

    /**
     * Turns an administrative lock into a security lock. The account stays locked throughout, so the old password
     * works at no moment in between. There is no way back: nothing here or elsewhere makes a lock weaker.
     *
     * The type is read under the lock on the account. An unlock or a second escalation at the same moment waits,
     * and whichever comes second sees what the first one did.
     *
     * @throws ValidationException
     */
    public function escalate(User $account, User $actor, string $reason): void
    {
        $reason = trim($reason);
        Validator::make(['reason' => $reason], [
            'reason' => ['required', 'min:'.self::MIN_REASON, 'max:'.self::MAX_REASON],
        ], attributes: ['reason' => __('platform.accounts.reason')])->validate();

        $companyIds = $this->companiesToLock($account);

        DB::transaction(function () use ($account, $actor, $reason, $companyIds) {
            $this->lock->companies($companyIds);
            [$account, $actor] = $this->lockedAccounts($account, $actor);
            Gate::forUser($actor)->authorize('escalateLock', $account);

            $type = $this->accountLocks->typeOf($account);

            if ($type === LockType::Security) {
                throw ValidationException::withMessages(['lock' => __('platform.accounts.already_security')]);
            }

            $revoked = $this->revokeInvitation->allSentBy($account, $companyIds, $actor);

            if ($revoked === null) {
                throw ValidationException::withMessages(['lock' => __('platform.accounts.escalate_retry')]);
            }

            $account->forceFill(['password_reset_required_at' => now()]);
            $this->shutOut($account, $actor);
            $this->audit->record(AuditEvent::AccountLockEscalated, $actor, subject: $account, changes: [
                'reason' => $reason,
                'type' => ['before' => $type?->value, 'after' => LockType::Security->value],
                'invitations_revoked' => $revoked,
                'password_reset_required' => true,
            ]);
        });
    }

    /** A security lock leaves the requirement of a new password in place. Only a completed reset ends it. */
    public function unlock(User $account, User $actor): void
    {
        DB::transaction(function () use ($account, $actor) {
            [$account, $actor] = $this->lockedAccounts($account, $actor);
            Gate::forUser($actor)->authorize('unlock', $account);

            // A request that was running during the lock may have stored a session or a reset link afterwards.
            $this->deleteResetLinks($account);
            $this->revokeSessions->handle($account, actor: $actor);
            $account->forceFill(['status' => UserStatus::Active])->save();
            $this->audit->record(AuditEvent::AccountUnlocked, $actor, subject: $account, changes: $account->canSignIn() ? [] : ['password_reset_required' => true]);
        });
    }

    /**
     * The companies the person belongs to and those of their open invitations. Read before the transaction, so
     * that everything read after the locks is current.
     *
     * @return list<int>
     */
    private function companiesToLock(User $account): array
    {
        $companyIds = CompanyMembership::query()->withoutGlobalScope(CompanyScope::class)->where('user_id', $account->id)->pluck('company_id')->all();

        return array_values(array_unique([...$companyIds, ...$this->revokeInvitation->companiesWithOpenInvitationsOf($account)]));
    }

    private function shutOut(User $account, User $actor): void
    {
        $account->forceFill(['status' => UserStatus::Locked, 'remember_token' => null])->save();
        $this->deleteResetLinks($account);
        $this->revokeSessions->handle($account, actor: $actor);
    }

    private function deleteResetLinks(User $account): void
    {
        DB::table(config('auth.passwords.users.table'))->where('email', $account->email)->delete();
    }

    /**
     * @param  Collection<int, CompanyMembership>  $affected
     * @param  list<string>  $confirmedCompanies
     */
    private function ensureConfirmed(Collection $affected, array $confirmedCompanies): void
    {
        $current = $affected->map(fn (CompanyMembership $membership) => $membership->company->public_id)->sort()->values()->all();
        sort($confirmedCompanies);

        if ($current !== $confirmedCompanies) {
            throw new AffectedCompaniesChanged;
        }
    }

    /**
     * The full record belongs to the platform. Each company gets an entry and a notice of its own, without the
     * reason and without the other companies: those would reveal where else the person works.
     *
     * @param  Collection<int, CompanyMembership>  $affected
     */
    private function recordLock(User $account, User $actor, LockType $type, string $reason, Collection $affected, int $revokedInvitations): void
    {
        $classification = $affected->isEmpty() ? LockClassification::Standard : LockClassification::Emergency;

        $this->audit->record(AuditEvent::AccountLocked, $actor, subject: $account, changes: [
            'reason' => $reason,
            'type' => $type->value,
            'classification' => $classification->value,
            'companies' => $affected->map(fn (CompanyMembership $membership) => [
                'id' => $membership->company->public_id,
                'name' => $membership->company->name,
                'notified' => AdministratorLockedNotice::send($membership->company, $account),
            ])->all(),
            'invitations_revoked' => $revokedInvitations,
            'password_reset_required' => $account->password_reset_required_at !== null,
        ]);

        foreach ($affected as $membership) {
            $this->audit->record(AuditEvent::LastAdministratorLocked, $actor, $membership->company_id, $membership, [
                'status' => ['before' => UserStatus::Active->value, 'after' => UserStatus::Locked->value],
                'classification' => $classification->value,
            ]);
        }
    }

    /**
     * Both rows, in the same order for everyone. Two super admins who lock each other then take turns, and the
     * second finds their own account locked.
     *
     * @return array{User, User}
     */
    private function lockedAccounts(User $account, User $actor): array
    {
        $accounts = User::query()->whereKey([$account->id, $actor->id])->orderBy('id')->lockForUpdate()->get();

        return [$accounts->findOrFail($account->id), $accounts->findOrFail($actor->id)];
    }
}
