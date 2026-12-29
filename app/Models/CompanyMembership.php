<?php

namespace App\Models;

use App\Enums\CompanyPermission;
use App\Enums\CompanyRole;
use App\Enums\EmploymentStatus;
use App\Enums\MembershipStatus;
use App\Models\Concerns\BelongsToCompany;
use App\Models\Concerns\HasPublicId;
use Database\Factories\CompanyMembershipFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;

/** The link between a person and one company. Company, person, status and roles change only through actions. */
class CompanyMembership extends Model
{
    /** @use HasFactory<CompanyMembershipFactory> */
    use BelongsToCompany, HasFactory, HasPublicId;

    /**
     * @var list<string>
     */
    protected $fillable = ['display_name', 'employee_number', 'employment_status', 'hired_on'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => MembershipStatus::class,
            'employment_status' => EmploymentStatus::class,
            'hired_on' => 'date',
            'joined_at' => 'datetime',
            'expires_at' => 'datetime',
            'suspended_at' => 'datetime',
            'ended_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return HasMany<CompanyMembershipRole, $this>
     */
    public function roles(): HasMany
    {
        return $this->hasMany(CompanyMembershipRole::class);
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

    public function hasRole(CompanyRole ...$roles): bool
    {
        return $this->roles->contains(fn (CompanyMembershipRole $assigned) => in_array($assigned->role, $roles, true));
    }

    public function allows(CompanyPermission $permission): bool
    {
        return $this->permissions()->containsStrict($permission);
    }

    /**
     * @return Collection<int, CompanyPermission>
     */
    public function permissions(): Collection
    {
        return $this->roles->toBase()->flatMap(fn (CompanyMembershipRole $assigned) => $assigned->role->permissions())->uniqueStrict()->values();
    }

    /** An ended or expired membership gives no access. A new invitation can bring it back. */
    public function isOver(): bool
    {
        return $this->status === MembershipStatus::Ended || $this->isExpired();
    }

    public function isExpired(): bool
    {
        return $this->expires_at !== null && $this->expires_at->isPast();
    }

    public function name(): string
    {
        return $this->display_name ?? $this->user->name;
    }
}
