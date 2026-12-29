<?php

namespace Tests\Concerns;

use Illuminate\Contracts\Validation\UncompromisedVerifier;

final class FakeUncompromisedVerifier implements UncompromisedVerifier
{
    public const LEAKED = 'password-in-a-leak';

    public function verify($data): bool
    {
        return $data['value'] !== self::LEAKED;
    }
}
