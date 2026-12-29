<?php

namespace App\Enums;

enum BreakGlassCategory: string
{
    case Support = 'SUPPORT';
    case SecurityIncident = 'SECURITY_INCIDENT';
    case Legal = 'LEGAL';
    case DataInvestigation = 'DATA_INVESTIGATION';

    public function label(): string
    {
        return __('platform.break_glass.categories.'.$this->value);
    }
}
