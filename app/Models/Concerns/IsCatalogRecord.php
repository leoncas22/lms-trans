<?php

namespace App\Models\Concerns;

use App\Enums\CatalogStatus;
use App\Models\CompanyMembership;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Shared by departments and positions. */
trait IsCatalogRecord
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['status' => CatalogStatus::class, 'archived_at' => 'datetime'];
    }

    /**
     * @return HasMany<CompanyMembership, $this>
     */
    public function memberships(): HasMany
    {
        return $this->hasMany(CompanyMembership::class);
    }

    public function isActive(): bool
    {
        return $this->status === CatalogStatus::Active;
    }

    /**
     * @param  Builder<static>  $query
     */
    public function scopeActive(Builder $query): void
    {
        $query->where($this->qualifyColumn('status'), CatalogStatus::Active);
    }
}
