<?php

namespace App\Models;

use App\Enums\CompanyStatus;
use App\Models\Concerns\HasPublicId;
use Database\Factories\CompanyFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Company extends Model
{
    /** @use HasFactory<CompanyFactory> */
    use HasFactory, HasPublicId;

    /**
     * @var list<string>
     */
    protected $fillable = ['name', 'code', 'timezone', 'locale'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['status' => CompanyStatus::class, 'suspended_at' => 'datetime'];
    }

    public function isActive(): bool
    {
        return $this->status === CompanyStatus::Active;
    }
}
