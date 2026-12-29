<?php

namespace App\Models;

use App\Enums\BreakGlassArea;
use App\Enums\BreakGlassCategory;
use App\Enums\BreakGlassDecision;
use App\Enums\BreakGlassEndReason;
use App\Enums\BreakGlassState;
use App\Models\Concerns\HasPublicId;
use Database\Factories\BreakGlassGrantFactory;
use Illuminate\Database\Eloquent\Casts\AsEnumCollection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A super admin's request to read one company's data. It belongs to the platform and is not scoped, so every
 * query for a company must filter by company_id explicitly.
 */
class BreakGlassGrant extends Model
{
    /** @use HasFactory<BreakGlassGrantFactory> */
    use HasFactory, HasPublicId;

    public const MAX_MINUTES = 60;

    public const MAX_EMERGENCY_MINUTES = 30;

    /** An unanswered request, or an approval that is not used, lapses after this time. */
    public const LAPSES_AFTER_HOURS = 24;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'reason_category' => BreakGlassCategory::class,
            'scopes' => AsEnumCollection::of(BreakGlassArea::class),
            'is_emergency' => 'boolean',
            'duration_minutes' => 'integer',
            'decision' => BreakGlassDecision::class,
            'end_reason' => BreakGlassEndReason::class,
            'requested_at' => 'datetime',
            'decided_at' => 'datetime',
            'started_at' => 'datetime',
            'expires_at' => 'datetime',
            'ended_at' => 'datetime',
            'reviewed_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Company, $this>
     */
    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    /** Calculated from the dates, so an expired grant stops working even if no scheduled job runs. */
    public function state(): BreakGlassState
    {
        if ($this->ended_at !== null) {
            return match ($this->end_reason) {
                BreakGlassEndReason::Revoked => BreakGlassState::Revoked,
                BreakGlassEndReason::Expired => BreakGlassState::Expired,
                default => BreakGlassState::Ended,
            };
        }

        if ($this->started_at !== null) {
            return $this->expires_at->isFuture() ? BreakGlassState::Active : BreakGlassState::Expired;
        }

        if ($this->decision === BreakGlassDecision::Rejected) {
            return BreakGlassState::Rejected;
        }

        if (($this->decided_at ?? $this->requested_at)->addHours(self::LAPSES_AFTER_HOURS)->isPast()) {
            return BreakGlassState::Lapsed;
        }

        return $this->decision === BreakGlassDecision::Approved ? BreakGlassState::Approved : BreakGlassState::Requested;
    }

    public function allows(BreakGlassArea $area): bool
    {
        return $this->scopes->contains($area);
    }

    public function needsReview(): bool
    {
        return $this->is_emergency && $this->reviewed_at === null;
    }
}
