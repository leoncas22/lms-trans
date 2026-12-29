<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use App\Models\Concerns\HasPublicId;
use App\Models\Concerns\IsCatalogRecord;
use Database\Factories\DepartmentFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Department extends Model
{
    /** @use HasFactory<DepartmentFactory> */
    use BelongsToCompany, HasFactory, HasPublicId, IsCatalogRecord;

    /**
     * @var list<string>
     */
    protected $fillable = ['code', 'name', 'description'];

    /**
     * @var array<string, string>
     */
    protected $attributes = ['status' => 'ACTIVE'];
}
