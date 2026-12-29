<?php

namespace App\Enums;

/** The kind of employment. It is information only and gives or takes no access. */
enum EmploymentStatus: string
{
    case Permanent = 'PERMANENT';
    case Contract = 'CONTRACT';
    case Probation = 'PROBATION';
    case Internship = 'INTERNSHIP';
    case External = 'EXTERNAL';

    public function label(): string
    {
        return __('companies.employment_status.'.$this->value);
    }
}
