<?php

namespace App\Support\Authentication;

use App\Models\User;
use Illuminate\Auth\EloquentUserProvider;
use Illuminate\Contracts\Auth\Authenticatable;

/**
 * Treats a locked account as if it did not exist. Laravel asks this provider on every request, page and
 * Livewire update alike, so locking takes effect at once and cannot be skipped by a missing middleware.
 */
final class ActiveUserProvider extends EloquentUserProvider
{
    public function retrieveById($identifier): ?Authenticatable
    {
        return $this->onlyActive(parent::retrieveById($identifier));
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

    private function onlyActive(?Authenticatable $user): ?Authenticatable
    {
        return $user instanceof User && $user->isActive() ? $user : null;
    }
}
