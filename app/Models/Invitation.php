<?php

namespace App\Models;

use App\Enums\CompanyRole;
use App\Enums\InvitationState;
use App\Models\Concerns\BelongsToCompany;
use App\Models\Concerns\HasPublicId;
use Database\Factories\InvitationFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** An invitation to one company, bound to one email address. Only a hash of its token is stored. */
class Invitation extends Model
{
    /** @use HasFactory<InvitationFactory> */
    use BelongsToCompany, HasFactory, HasPublicId;

    public const MAX_VALID_DAYS = 7;

    /**
     * @var list<string>
     */
    protected $hidden = ['token_hash'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'sent_at' => 'datetime',
            'expires_at' => 'datetime',
            'accepted_at' => 'datetime',
            'revoked_at' => 'datetime',
        ];
    }

    public static function hashToken(#[\SensitiveParameter] string $token): string
    {
        return hash('sha256', $token);
    }

    /**
     * @return HasMany<InvitationRole, $this>
     */
    public function roles(): HasMany
    {
        return $this->hasMany(InvitationRole::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function inviter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'invited_by');
    }

    /**
     * @return BelongsTo<Department, $this>
     */
    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    /**
     * @return BelongsTo<Position, $this>
     */
    public function position(): BelongsTo
    {
        return $this->belongsTo(Position::class);
    }

    public function state(): InvitationState
    {
        return match (true) {
            $this->accepted_at !== null => InvitationState::Accepted,
            $this->revoked_at !== null => InvitationState::Revoked,
            $this->expires_at->isPast() => InvitationState::Expired,
            default => InvitationState::Pending,
        };
    }

    public function isOpen(): bool
    {
        return in_array($this->state(), [InvitationState::Pending, InvitationState::Expired], true);
    }

    public function invitesAdmin(): bool
    {
        return $this->roles->contains('role', CompanyRole::CompanyAdmin);
    }

    /**
     * @param  Builder<static>  $query
     */
    public function scopeInState(Builder $query, InvitationState $state): void
    {
        match ($state) {
            InvitationState::Accepted => $query->whereNotNull('accepted_at'),
            InvitationState::Revoked => $query->whereNotNull('revoked_at'),
            InvitationState::Expired => $query->whereNull(['accepted_at', 'revoked_at'])->where('expires_at', '<=', now()),
            InvitationState::Pending => $query->whereNull(['accepted_at', 'revoked_at'])->where('expires_at', '>', now()),
        };
    }
}
