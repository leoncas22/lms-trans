<?php

namespace App\Enums;

enum BreakGlassArea: string
{
    case People = 'PEOPLE';
    case Audit = 'AUDIT';

    public function label(): string
    {
        return __('platform.break_glass.areas.'.$this->value);
    }
}
