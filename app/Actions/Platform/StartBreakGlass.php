<?php

namespace App\Actions\Platform;

use App\Enums\AuditEvent;
use App\Models\BreakGlassGrant;
use App\Models\User;
use App\Notifications\Platform\BreakGlassNotice;
use App\Support\Audit\AuditLogger;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

final class StartBreakGlass
{
    public function __construct(private AuditLogger $audit) {}

    public function handle(BreakGlassGrant $grant, User $actor): void
    {
        DB::transaction(function () use ($grant, $actor) {
            $grant = BreakGlassGrant::query()->lockForUpdate()->findOrFail($grant->id);
            Gate::forUser($actor)->authorize('start', $grant);

            $now = now();
            $grant->forceFill(['started_at' => $now, 'expires_at' => $now->copy()->addMinutes($grant->duration_minutes)])->save();

            $this->audit->record(AuditEvent::BreakGlassStarted, $actor, subject: $grant, grant: $grant);
            BreakGlassNotice::tellCompany($grant, AuditEvent::BreakGlassStarted);
        });
    }
}
