<?php

namespace App\Actions\Platform;

use App\Enums\AuditEvent;
use App\Enums\BreakGlassDecision;
use App\Models\BreakGlassGrant;
use App\Models\User;
use App\Notifications\Platform\BreakGlassNotice;
use App\Support\Audit\AuditLogger;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

final class DecideBreakGlass
{
    public function __construct(private AuditLogger $audit) {}

    public function handle(BreakGlassGrant $grant, User $actor, bool $approve): void
    {
        DB::transaction(function () use ($grant, $actor, $approve) {
            $grant = BreakGlassGrant::query()->lockForUpdate()->findOrFail($grant->id);
            Gate::forUser($actor)->authorize('decide', $grant);

            $grant->forceFill([
                'decision' => $approve ? BreakGlassDecision::Approved : BreakGlassDecision::Rejected,
                'decided_by' => $actor->id,
                'decided_at' => now(),
            ])->save();

            $event = $approve ? AuditEvent::BreakGlassApproved : AuditEvent::BreakGlassRejected;
            $this->audit->record($event, $actor, subject: $grant, grant: $grant);
            BreakGlassNotice::tellRequester($grant, $event);
        });
    }
}
