<?php

namespace App\Models;

use App\Enums\CompanyRole;
use App\Enums\MembershipStatus;
use App\Enums\PlatformRole;
use App\Enums\UserStatus;
use App\Models\Concerns\HasPublicId;
use App\Models\Scopes\CompanyScope;
use App\Notifications\Account\ResetPassword;
use App\Notifications\Account\VerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Contracts\Translation\HasLocalePreference;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Fortify\TwoFactorAuthenticatable;

/** The global identity. It has no company and no company role: those belong to a CompanyMembership. */
class User extends Authenticatable implements HasLocalePreference, MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, HasPublicId, Notifiable, TwoFactorAuthenticatable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
        'two_factor_secret',
        'two_factor_recovery_codes',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'status' => UserStatus::class,
            'password_reset_required_at' => 'datetime',
            'last_login_at' => 'datetime',
            'two_factor_confirmed_at' => 'datetime',
        ];
    }

    /**
     * @return HasMany<PlatformRoleAssignment, $this>
     */
    public function platformRoleAssignments(): HasMany
    {
        return $this->hasMany(PlatformRoleAssignment::class);
    }

    public function isActive(): bool
    {
        return $this->status === UserStatus::Active;
    }

    /** After an emergency lock, unlocking alone is not enough: the owner must also have set a new password. */
    public function canSignIn(): bool
    {
        return $this->isActive() && $this->password_reset_required_at === null;
    }

    /** Platform rights only. It says nothing about any company. */
    public function isSuperAdmin(): bool
    {
        return $this->platformRoleAssignments()
            ->where('role', PlatformRole::SuperAdmin)
            ->whereNull('revoked_at')
            ->exists();
    }

    /** Required for super admins, and for anyone who administers at least one company. */
    public function requiresTwoFactor(): bool
    {
        return $this->isSuperAdmin() || CompanyMembershipRole::query()
            ->withoutGlobalScope(CompanyScope::class)
            ->join('company_memberships', 'company_memberships.id', '=', 'company_membership_roles.company_membership_id')
            ->whereColumn('company_memberships.company_id', 'company_membership_roles.company_id')
            ->where('company_memberships.user_id', $this->id)
            ->where('company_memberships.status', MembershipStatus::Active)
            ->where('company_membership_roles.role', CompanyRole::CompanyAdmin)
            ->exists();
    }

    public function preferredLocale(): ?string
    {
        return $this->locale;
    }

    public function sendPasswordResetNotification(#[\SensitiveParameter] $token): void
    {
        $this->notify(ResetPassword::for($this, $token));
    }

    public function sendEmailVerificationNotification(): void
    {
        $this->notify(VerifyEmail::for($this));
    }
}
