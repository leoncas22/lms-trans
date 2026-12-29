<?php

namespace App\Models;

use App\Enums\CompanyRole;
use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Model;

class InvitationRole extends Model
{
    use BelongsToCompany;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['role' => CompanyRole::class];
    }
}
