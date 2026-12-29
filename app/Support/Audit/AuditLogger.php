<?php

namespace App\Support\Audit;

use App\Enums\AuditEvent;
use App\Models\AuditLog;
use App\Models\BreakGlassGrant;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Request;
use Illuminate\Support\Str;

/** Writes audit entries. Never pass passwords, tokens, codes or secrets as changes. */
final class AuditLogger
{
    /**
     * @param  array<string, mixed>  $changes
     */
    public function record(
        AuditEvent $event,
        ?User $actor = null,
        ?int $companyId = null,
        ?Model $subject = null,
        array $changes = [],
        ?BreakGlassGrant $grant = null,
    ): AuditLog {
        $userAgent = app()->runningInConsole() && ! app()->runningUnitTests() ? 'console' : Request::userAgent();

        return AuditLog::query()->forceCreate([
            'event' => $event,
            'actor_id' => $actor?->id,
            'company_id' => $companyId ?? $grant?->company_id,
            'break_glass_grant_id' => $grant?->id,
            'subject_type' => $subject?->getMorphClass(),
            'subject_id' => $subject?->getKey(),
            'changes' => $changes === [] ? null : $changes,
            'ip_address' => Request::ip(),
            'user_agent' => $userAgent === null ? null : Str::limit($userAgent, 490),
        ]);
    }
}
