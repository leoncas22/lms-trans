<?php

namespace App\Actions\Platform;

use App\Actions\Account\RevokeSessions;
use App\Enums\AuditEvent;
use App\Enums\UserStatus;
use App\Models\User;
use App\Support\Audit\AuditLogger;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

final class ChangeAccountStatus
{
    public function __construct(private RevokeSessions $revokeSessions, private AuditLogger $audit) {}

    /** Blocks the person in every company, from their next request. */
    public function lock(User $account, User $actor): void
    {
        DB::transaction(function () use ($account, $actor) {
            $account = User::query()->lockForUpdate()->findOrFail($account->id);
            Gate::forUser($actor)->authorize('lock', $account);

            $account->forceFill(['status' => UserStatus::Locked])->save();
            $this->audit->record(AuditEvent::AccountLocked, $actor, subject: $account);
            $this->revokeSessions->handle($account, actor: $actor);
        });
    }

    public function unlock(User $account, User $actor): void
    {
        DB::transaction(function () use ($account, $actor) {
            $account = User::query()->lockForUpdate()->findOrFail($account->id);
            Gate::forUser($actor)->authorize('unlock', $account);

            $account->forceFill(['status' => UserStatus::Active])->save();
            $this->audit->record(AuditEvent::AccountUnlocked, $actor, subject: $account);
        });
    }
}
