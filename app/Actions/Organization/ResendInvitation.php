<?php

namespace App\Actions\Organization;

use App\Enums\AuditEvent;
use App\Enums\InvitationState;
use App\Models\Invitation;
use App\Models\Scopes\CompanyScope;
use App\Models\User;
use App\Notifications\Organization\InvitationLink;
use App\Support\Audit\AuditLogger;
use App\Support\Tenancy\CompanyLock;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final class ResendInvitation
{
    public function __construct(private CompanyLock $lock, private AuditLogger $audit) {}

    /**
     * Sends a new link with a new expiry date. The link in the earlier email stops working.
     *
     * @throws ValidationException
     */
    public function handle(Invitation $invitation, User $actor): void
    {
        DB::transaction(function () use ($invitation, $actor) {
            $invitation = $this->lock->invitation($invitation);
            $refuse = fn (string $reason) => throw ValidationException::withMessages(['invitation' => __('invitations.errors.'.$reason)]);

            if (! $invitation->isOpen()) {
                $refuse('closed');
            }

            if (! $invitation->company->isActive()) {
                $refuse('company_inactive');
            }

            $newerInvitation = Invitation::query()->withoutGlobalScope(CompanyScope::class)
                ->where('company_id', $invitation->company_id)->where('email', $invitation->email)
                ->whereKeyNot($invitation->id)->inState(InvitationState::Pending);

            if ($newerInvitation->exists()) {
                $refuse('already_invited');
            }

            $token = Str::random(64);
            $invitation->forceFill([
                'token_hash' => Invitation::hashToken($token),
                'sent_at' => now(),
                'sent_count' => $invitation->sent_count + 1,
                'expires_at' => now()->addDays($invitation->valid_days),
            ])->save();

            $this->audit->record(AuditEvent::InvitationResent, $actor, $invitation->company_id, $invitation);
            InvitationLink::send($invitation, $invitation->company, $token);
        });
    }
}
