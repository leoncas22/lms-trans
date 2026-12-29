<?php

namespace App\Support\Tenancy;

use Illuminate\Contracts\Session\Session;

/** Remembers which membership was selected. It is only a choice: SetCompanyContext proves the access each time. */
final class ActiveCompanySession
{
    private const KEY = 'active_membership_id';

    public function __construct(private Session $session) {}

    public function membershipId(): ?int
    {
        return $this->session->get(self::KEY);
    }

    /** Renews the session identifier but keeps the CSRF token, so forms in other tabs stay usable. */
    public function select(int $membershipId): void
    {
        $this->session->migrate(true);
        $this->session->put(self::KEY, $membershipId);
    }

    public function forget(): void
    {
        $this->session->forget(self::KEY);
    }
}
