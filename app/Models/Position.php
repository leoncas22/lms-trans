<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use App\Models\Concerns\HasPublicId;
use App\Models\Concerns\IsCatalogRecord;
use Database\Factories\PositionFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Position extends Model
{
    /** @use HasFactory<PositionFactory> */
    use BelongsToCompany, HasFactory, HasPublicId, IsCatalogRecord;

    /**
     * @var list<string>
     */
    protected $fillable = ['code', 'name', 'description'];

    /**
     * @var array<string, string>
     */
    protected $attributes = ['status' => 'ACTIVE'];

    /**
     * @return BelongsTo<Department, $this>
     */
    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }
}
