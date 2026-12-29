<?php

namespace App\Actions\Platform;

use App\Enums\AuditEvent;
use App\Enums\BreakGlassArea;
use App\Enums\BreakGlassCategory;
use App\Models\BreakGlassGrant;
use App\Models\Company;
use App\Models\User;
use App\Notifications\Platform\BreakGlassNotice;
use App\Support\Audit\AuditLogger;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/** An emergency starts at once. Everything else waits for an approval. */
final class RequestBreakGlass
{
    public function __construct(private AuditLogger $audit) {}

    /**
     * @param  list<BreakGlassArea>  $areas
     *
     * @throws ValidationException
     */
    public function handle(
        User $requester,
        Company $company,
        BreakGlassCategory $category,
        string $reason,
        ?string $reference,
        array $areas,
        int $minutes,
        bool $isEmergency,
    ): BreakGlassGrant {
        Gate::forUser($requester)->authorize('create', BreakGlassGrant::class);

        return DB::transaction(function () use ($requester, $company, $category, $reason, $reference, $areas, $minutes, $isEmergency) {
            User::query()->whereKey($requester->id)->lockForUpdate()->sole();

            if ($isEmergency) {
                $this->ensureEmergencyIsAllowed($requester, $company, $category, $minutes);
            }

            $now = now();
            $grant = BreakGlassGrant::query()->forceCreate([
                'company_id' => $company->id,
                'requested_by' => $requester->id,
                'reason_category' => $category,
                'reason' => $reason,
                'reference' => $reference,
                'scopes' => $areas,
                'duration_minutes' => min($minutes, BreakGlassGrant::MAX_MINUTES),
                'is_emergency' => $isEmergency,
                'requested_at' => $now,
                'started_at' => $isEmergency ? $now : null,
                'expires_at' => $isEmergency ? $now->copy()->addMinutes($minutes) : null,
            ]);

            $this->audit->record(AuditEvent::BreakGlassRequested, $requester, subject: $grant, changes: [
                'category' => $category->value,
                'reason' => $reason,
                'areas' => array_column($areas, 'value'),
                'minutes' => $minutes,
                'emergency' => $isEmergency,
            ], grant: $grant);

            if ($isEmergency) {
                $this->audit->record(AuditEvent::BreakGlassStarted, $requester, subject: $grant, grant: $grant);
            }

            BreakGlassNotice::tellCompany($grant, $isEmergency ? AuditEvent::BreakGlassStarted : AuditEvent::BreakGlassRequested);

            return $grant;
        });
    }

    /** Without the last check, emergencies could follow each other and never need an approval. */
    private function ensureEmergencyIsAllowed(User $requester, Company $company, BreakGlassCategory $category, int $minutes): void
    {
        $problem = match (true) {
            $category !== BreakGlassCategory::SecurityIncident => 'emergency_category',
            $minutes > BreakGlassGrant::MAX_EMERGENCY_MINUTES => 'emergency_duration',
            BreakGlassGrant::query()->where('requested_by', $requester->id)->where('company_id', $company->id)
                ->where('is_emergency', true)->whereNull('reviewed_at')->exists() => 'emergency_unreviewed',
            default => null,
        };

        if ($problem !== null) {
            throw ValidationException::withMessages(['emergency' => __('platform.break_glass.errors.'.$problem)]);
        }
    }
}
