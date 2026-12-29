<?php

namespace App\Support\Authentication;

use App\Models\User;
use Illuminate\Auth\EloquentUserProvider;
use Illuminate\Contracts\Auth\Authenticatable;

/**
 * Treats a locked account as if it did not exist. Laravel asks this provider on every request, page and
 * Livewire update alike, so locking takes effect at once and cannot be skipped by a missing middleware.
 *
 * An account that must set a new password first is found by its address, because the password reset needs it.
 * It has no session, and no password is accepted for it.
 */
final class ActiveUserProvider extends EloquentUserProvider
{
    public function retrieveById($identifier): ?Authenticatable
    {
        $user = $this->onlyActive(parent::retrieveById($identifier));

        return $user?->canSignIn() ? $user : null;
    }

    /** "Remember me" is not offered: it would sign people in again without their second factor. */
    public function retrieveByToken($identifier, #[\SensitiveParameter] $token): ?Authenticatable
    {
        return null;
    }

    public function retrieveByCredentials(#[\SensitiveParameter] array $credentials): ?Authenticatable
    {
        return $this->onlyActive(parent::retrieveByCredentials($credentials));
    }

    /** The password is checked either way, so the answer takes as long as for any other account. */
    public function validateCredentials(Authenticatable $user, #[\SensitiveParameter] array $credentials): bool
    {
        return parent::validateCredentials($user, $credentials) && $user instanceof User && $user->canSignIn();
    }

    private function onlyActive(?Authenticatable $user): ?User
    {
        return $user instanceof User && $user->isActive() ? $user : null;
    }
}
