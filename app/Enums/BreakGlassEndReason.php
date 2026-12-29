<?php

namespace App\Enums;

enum BreakGlassEndReason: string
{
    case Finished = 'FINISHED';
    case Revoked = 'REVOKED';
    case Expired = 'EXPIRED';
}
