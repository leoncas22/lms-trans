<?php

namespace App\Support\Tenancy;

use LogicException;

final class MissingCompanyContext extends LogicException
{
    public static function throwIf(bool $condition): void
    {
        if ($condition) {
            throw new self('Company data was used without a company context.');
        }
    }
}
