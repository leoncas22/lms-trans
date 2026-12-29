<?php

namespace App\Actions\Platform;

use App\Enums\AuditEvent;
use App\Enums\BreakGlassEndReason;
use App\Models\BreakGlassGrant;
use App\Models\User;
use App\Notifications\Platform\BreakGlassNotice;
use App\Support\Audit\AuditLogger;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

/** The requester finishes, or the company or another super admin takes the access away. */
final class EndBreakGlass
{
    public function __construct(private AuditLogger $audit) {}

    public function finish(BreakGlassGrant $grant, User $actor): void
    {
        $this->end($grant, $actor, 'end', BreakGlassEndReason::Finished, AuditEvent::BreakGlassEnded);
    }

    public function revoke(BreakGlassGrant $grant, User $actor): void
    {
        $this->end($grant, $actor, 'revoke', BreakGlassEndReason::Revoked, AuditEvent::BreakGlassRevoked);
    }

    private function end(BreakGlassGrant $grant, User $actor, string $ability, BreakGlassEndReason $reason, AuditEvent $event): void
    {
        DB::transaction(function () use ($grant, $actor, $ability, $reason, $event) {
            $grant = BreakGlassGrant::query()->lockForUpdate()->findOrFail($grant->id);
            Gate::forUser($actor)->authorize($ability, $grant);

            $grant->forceFill(['ended_at' => now(), 'ended_by' => $actor->id, 'end_reason' => $reason])->save();

            $this->audit->record($event, $actor, subject: $grant, grant: $grant);
            BreakGlassNotice::tellCompany($grant, $event);

            if ($grant->requested_by !== $actor->id) {
                BreakGlassNotice::tellRequester($grant, $event);
            }
        });
    }
}
