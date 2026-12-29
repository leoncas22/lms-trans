<?php

namespace App\Enums;

enum BreakGlassState: string
{
    case Requested = 'REQUESTED';
    case Approved = 'APPROVED';
    case Rejected = 'REJECTED';
    case Lapsed = 'LAPSED';
    case Active = 'ACTIVE';
    case Expired = 'EXPIRED';
    case Revoked = 'REVOKED';
    case Ended = 'ENDED';

    public function label(): string
    {
        return __('platform.break_glass.states.'.$this->value);
    }

    public function tone(): string
    {
        return match ($this) {
            self::Requested, self::Active => 'warning',
            self::Approved => 'info',
            self::Rejected, self::Revoked => 'danger',
            default => 'neutral',
        };
    }
}
