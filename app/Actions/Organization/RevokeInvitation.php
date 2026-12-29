<?php

namespace App\Actions\Organization;

use App\Enums\AuditEvent;
use App\Models\Invitation;
use App\Models\Scopes\CompanyScope;
use App\Models\User;
use App\Support\Audit\AuditLogger;
use App\Support\Tenancy\CompanyLock;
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

    private function revoke(Invitation $invitation, User $actor): void
    {
        $invitation->forceFill(['revoked_at' => now(), 'revoked_by' => $actor->id])->save();
        $this->audit->record(AuditEvent::InvitationRevoked, $actor, $invitation->company_id, $invitation);
    }
}
