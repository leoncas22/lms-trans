<?php

namespace App\Enums;

/** Calculated from the dates of an invitation and never stored. */
enum InvitationState: string
{
    case Pending = 'PENDING';
    case Expired = 'EXPIRED';
    case Accepted = 'ACCEPTED';
    case Revoked = 'REVOKED';

    public function label(): string
    {
        return __('invitations.states.'.$this->value);
    }

    public function tone(): string
    {
        return match ($this) {
            self::Pending => 'info',
            self::Expired => 'warning',
            self::Accepted => 'success',
            self::Revoked => 'neutral',
        };
    }
}
