<?php

namespace App\Actions\Platform;

use App\Enums\AuditEvent;
use App\Models\BreakGlassGrant;
use App\Models\User;
use App\Support\Audit\AuditLogger;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

final class ReviewBreakGlass
{
    public function __construct(private AuditLogger $audit) {}

    public function handle(BreakGlassGrant $grant, User $actor, string $note): void
    {
        DB::transaction(function () use ($grant, $actor, $note) {
            $grant = BreakGlassGrant::query()->lockForUpdate()->findOrFail($grant->id);
            Gate::forUser($actor)->authorize('review', $grant);

            $grant->forceFill(['reviewed_by' => $actor->id, 'reviewed_at' => now(), 'review_note' => $note])->save();
            $this->audit->record(AuditEvent::BreakGlassReviewed, $actor, subject: $grant, grant: $grant);
        });
    }
}
