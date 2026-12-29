<?php

namespace App\Actions\Account;

use App\Models\User;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Actions\GenerateNewRecoveryCodes;
use Laravel\Fortify\Contracts\TwoFactorAuthenticationProvider;
use Laravel\Fortify\Events\TwoFactorAuthenticationConfirmed;
use Laravel\Fortify\Fortify;

/**
 * Stores a new secret only after a code from the new device was accepted. Fortify's own flow writes the secret
 * first, which would leave an account without a second factor while a device is being replaced.
 */
final class ConfirmTwoFactorSetup
{
    public function __construct(
        private TwoFactorAuthenticationProvider $provider,
        private GenerateNewRecoveryCodes $generateRecoveryCodes,
    ) {}

    /**
     * @return list<string> the recovery codes, to be shown once
     *
     * @throws ValidationException
     */
    public function handle(User $user, #[\SensitiveParameter] string $secret, #[\SensitiveParameter] string $code): array
    {
        if (preg_match('/^\d{6}$/', trim($code)) !== 1 || ! $this->provider->verify($secret, trim($code))) {
            throw ValidationException::withMessages(['code' => __('auth.challenge.invalid')]);
        }

        $user->forceFill([
            'two_factor_secret' => Fortify::currentEncrypter()->encrypt($secret),
            'two_factor_confirmed_at' => now(),
        ])->save();

        TwoFactorAuthenticationConfirmed::dispatch($user);
        ($this->generateRecoveryCodes)($user);

        return $user->recoveryCodes();
    }
}
