<?php

namespace App\Enums;

enum CompanyRole: string
{
    case CompanyAdmin = 'COMPANY_ADMIN';
    case Trainer = 'TRAINER';
    case Employee = 'EMPLOYEE';

    public function label(): string
    {
        return __('companies.roles.'.$this->value);
    }
}
