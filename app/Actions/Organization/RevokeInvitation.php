<?php

namespace App\Actions\Organization;

use App\Enums\AuditEvent;
use App\Models\Invitation;
use App\Models\Scopes\CompanyScope;
use App\Models\User;
use App\Support\Audit\AuditLogger;
use App\Support\Tenancy\CompanyLock;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class RevokeInvitation
{
    public function __construct(private CompanyLock $lock, private AuditLogger $audit) {}

    /**
     * @throws ValidationException
     */
    public function handle(Invitation $invitation, User $actor): void
    {
        DB::transaction(function () use ($invitation, $actor) {
            $invitation = $this->lock->invitation($invitation);

            if (! $invitation->isOpen()) {
                throw ValidationException::withMessages(['invitation' => __('invitations.errors.closed')]);
            }

            $this->revoke($invitation, $actor);
        });
    }

    /** Ends every open invitation of one address in one company. The caller holds the lock on the company, and
     * locking a range of rows here as well would hold up other companies. */
    public function allFor(int $companyId, string $email, User $actor): void
    {
        Invitation::query()
            ->withoutGlobalScope(CompanyScope::class)
            ->where('company_id', $companyId)
            ->where('email', $email)
            ->whereNull(['accepted_at', 'revoked_at'])
            ->get()
            ->each(fn (Invitation $invitation) => $this->revoke($invitation, $actor));
    }

    /**
     * Every invitation the account sent that nobody has accepted, in all companies. Accepted ones and the
     * memberships they led to stay. The caller holds the locks on the given companies.
     *
     * @param  list<int>  $lockedCompanyIds
     * @return ?int how many were revoked, or null, with nothing revoked, when a company among them is not locked
     */
    public function allSentBy(User $account, array $lockedCompanyIds, User $actor): ?int
    {
        $invitations = $this->openSentBy($account)->orderBy('id')->get();

        if ($invitations->pluck('company_id')->diff($lockedCompanyIds)->isNotEmpty()) {
            return null;
        }

        $invitations->each(fn (Invitation $invitation) => $this->revoke($invitation, $actor));

        return $invitations->count();
    }

    /**
     * @return list<int>
     */
    public function companiesWithOpenInvitationsOf(User $account): array
    {
        return $this->openSentBy($account)->distinct()->pluck('company_id')->all();
    }

    /**
     * @return Builder<Invitation>
     */
    private function openSentBy(User $account): Builder
    {
        return Invitation::query()
            ->withoutGlobalScope(CompanyScope::class)
            ->where('invited_by', $account->id)
            ->whereNull(['accepted_at', 'revoked_at']);
    }

    private function revoke(Invitation $invitation, User $actor): void
    {
        $invitation->forceFill(['revoked_at' => now(), 'revoked_by' => $actor->id])->save();
        $this->audit->record(AuditEvent::InvitationRevoked, $actor, $invitation->company_id, $invitation);
    }
}
