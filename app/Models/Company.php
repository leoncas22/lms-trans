<?php

namespace App\Models;

use App\Enums\CompanyStatus;
use App\Models\Concerns\HasPublicId;
use Database\Factories\CompanyFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Company extends Model
{
    /** @use HasFactory<CompanyFactory> */
    use HasFactory, HasPublicId;

    /**
     * @var list<string>
     */
    protected $fillable = ['name', 'code', 'timezone', 'locale', 'email', 'phone', 'address'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['status' => CompanyStatus::class, 'suspended_at' => 'datetime', 'archived_at' => 'datetime'];
    }

    /**
     * @return HasMany<AuditLog, $this>
     */
    public function auditEntries(): HasMany
    {
        return $this->hasMany(AuditLog::class);
    }

    public function isActive(): bool
    {
        return $this->status === CompanyStatus::Active;
    }
}
