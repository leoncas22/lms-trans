<?php

namespace App\Actions\Account;

use App\Enums\AuditEvent;
use App\Models\User;
use App\Support\Audit\AuditLogger;
use Illuminate\Support\Facades\DB;

final class RevokeSessions
{
    public function __construct(private AuditLogger $audit) {}

    public function handle(User $user, ?string $except = null, ?User $actor = null): int
    {
        return DB::transaction(function () use ($user, $except, $actor) {
            $ended = DB::table(config('session.table'))
                ->where('user_id', $user->id)
                ->when($except !== null, fn ($query) => $query->where('id', '!=', $except))
                ->delete();

            $this->audit->record(AuditEvent::SessionsRevoked, $actor ?? $user, subject: $user, changes: ['ended' => $ended]);

            return $ended;
        });
    }

    public function one(User $user, #[\SensitiveParameter] string $sessionId): void
    {
        DB::transaction(function () use ($user, $sessionId) {
            $ended = DB::table(config('session.table'))->where('user_id', $user->id)->where('id', $sessionId)->delete();

            $this->audit->record(AuditEvent::SessionsRevoked, $user, subject: $user, changes: ['ended' => $ended]);
        });
    }
}
