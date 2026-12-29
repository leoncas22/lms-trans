<?php

namespace App\Models;

use App\Enums\AuditEvent;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/**
 * Append only: the database refuses updates and deletes. Platform events have no company, so this model is
 * not scoped. Every query for a company must filter by company_id explicitly.
 */
class AuditLog extends Model
{
    public const UPDATED_AT = null;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['event' => AuditEvent::class, 'changes' => 'array', 'created_at' => 'datetime'];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }

    /**
     * Most subjects are company data, so load this only inside a company context.
     *
     * @return MorphTo<Model, $this>
     */
    public function subject(): MorphTo
    {
        return $this->morphTo();
    }

    /** What the entry is about, as people know it. The record may have been renamed since. */
    public function subjectName(): ?string
    {
        return match (true) {
            $this->subject instanceof CompanyMembership => $this->subject->name(),
            $this->subject instanceof Department,
            $this->subject instanceof Position,
            $this->subject instanceof Company,
            $this->subject instanceof User => $this->subject->name,
            $this->subject instanceof Invitation => $this->subject->email,
            default => null,
        };
    }
}
