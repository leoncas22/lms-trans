<?php

namespace App\Queries\Platform;

use App\Enums\AuditEvent;
use App\Enums\LockType;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

/** What the audit log says about the last lock of an account. Those entries cannot be changed or deleted. */
final class AccountLocks
{
    public function lastOf(User $account): ?AuditLog
    {
        return $this->entries($account)->where('event', AuditEvent::AccountLocked)->first();
    }

    /** The entry that turned the last lock into a security lock, if there is one. */
    public function escalationOf(User $account): ?AuditLog
    {
        $latest = $this->entries($account)->whereIn('event', [AuditEvent::AccountLocked, AuditEvent::AccountLockEscalated])->first();

        return $latest?->event === AuditEvent::AccountLockEscalated ? $latest : null;
    }

    /**
     * Null when the lock is older than the types. To decide something with it, hold the lock on the account row.
     */
    public function typeOf(User $account): ?LockType
    {
        return $this->escalationOf($account) !== null
            ? LockType::Security
            : LockType::tryFrom($this->lastOf($account)?->changes['type'] ?? '');
    }

    /**
     * @return Builder<AuditLog>
     */
    private function entries(User $account): Builder
    {
        return AuditLog::query()
            ->where('subject_type', $account->getMorphClass())
            ->where('subject_id', $account->id)
            ->with('actor')
            ->latest('id');
    }
}
