<?php

namespace App\Enums;

enum MembershipStatus: string
{
    case Active = 'ACTIVE';
    case Suspended = 'SUSPENDED';
    case Ended = 'ENDED';

    public function label(): string
    {
        return __('companies.membership_status.'.$this->value);
    }
}
