<?php

namespace App\Actions\Platform;

use App\Enums\AuditEvent;
use App\Enums\BreakGlassEndReason;
use App\Models\BreakGlassGrant;
use App\Notifications\Platform\BreakGlassNotice;
use App\Support\Audit\AuditLogger;
use Illuminate\Support\Facades\DB;

/** Access stops at the end time by itself. This only writes the end into the grant and the audit log. */
final class RecordExpiredBreakGlass
{
    public function __construct(private AuditLogger $audit) {}

    public function handle(): int
    {
        $recorded = 0;

        foreach (BreakGlassGrant::query()->whereNull('ended_at')->where('expires_at', '<=', now())->pluck('id') as $id) {
            $recorded += DB::transaction(function () use ($id) {
                $grant = BreakGlassGrant::query()->lockForUpdate()->findOrFail($id);

                if ($grant->ended_at !== null) {
                    return 0;
                }

                $grant->forceFill(['ended_at' => $grant->expires_at, 'end_reason' => BreakGlassEndReason::Expired])->save();
                $this->audit->record(AuditEvent::BreakGlassExpired, subject: $grant, grant: $grant);
                BreakGlassNotice::tellCompany($grant, AuditEvent::BreakGlassExpired);

                return 1;
            });
        }

        return $recorded;
    }
}
