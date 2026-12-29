<?php

namespace App\Enums;

/** Departments and positions are archived, never deleted, because memberships refer to them. */
enum CatalogStatus: string
{
    case Active = 'ACTIVE';
    case Archived = 'ARCHIVED';

    public function label(): string
    {
        return __('companies.catalog_status.'.$this->value);
    }

    public function tone(): string
    {
        return $this === self::Active ? 'success' : 'neutral';
    }
}
