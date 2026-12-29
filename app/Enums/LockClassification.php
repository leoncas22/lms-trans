<?php

namespace App\Enums;

/** An emergency lock leaves at least one company without an active administrator. */
enum LockClassification: string
{
    case Standard = 'STANDARD';
    case Emergency = 'EMERGENCY';

    public function label(): string
    {
        return __('platform.accounts.classifications')[$this->value];
    }
}
