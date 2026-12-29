<?php

namespace App\Policies;

use App\Models\User;

/** The global identity. Company admins manage memberships and never the account itself. */
final class UserPolicy
{
    public function lock(User $user, User $account): bool
    {
        return $user->canSignIn() && $user->isSuperAdmin() && $user->id !== $account->id && $account->isActive();
    }

    /** Only from administrative to security, which the action checks while it holds the account. */
    public function escalateLock(User $user, User $account): bool
    {
        return $user->canSignIn() && $user->isSuperAdmin() && $user->id !== $account->id && ! $account->isActive();
    }

    public function unlock(User $user, User $account): bool
    {
        return $user->canSignIn() && $user->isSuperAdmin() && ! $account->isActive();
    }
}
