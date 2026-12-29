<?php

namespace App\Enums;

/** Only an active company can be entered. Suspended and archived companies keep all their data. */
enum CompanyStatus: string
{
    case Active = 'ACTIVE';
    case Suspended = 'SUSPENDED';
    case Archived = 'ARCHIVED';

    public function label(): string
    {
        return __('platform.companies.statuses.'.$this->value);
    }

    public function tone(): string
    {
        return match ($this) {
            self::Active => 'success',
            self::Suspended => 'warning',
            self::Archived => 'neutral',
        };
    }
}
