<?php

namespace App\Enums;

/** Why an account is locked. The super admin chooses it. It is never guessed from the lock itself. */
enum LockType: string
{
    case Security = 'SECURITY';
    case Administrative = 'ADMINISTRATIVE';

    public function label(): string
    {
        return __('platform.accounts.types')[$this->value];
    }
}
