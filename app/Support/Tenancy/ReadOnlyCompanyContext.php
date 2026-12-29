<?php

namespace App\Support\Tenancy;

use LogicException;

final class ReadOnlyCompanyContext extends LogicException
{
    public static function throwIf(bool $condition): void
    {
        if ($condition) {
            throw new self('Company data cannot be changed in a read-only context.');
        }
    }
}
