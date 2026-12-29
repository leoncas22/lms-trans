<?php

namespace App\Actions\Account;

use App\Enums\AuditEvent;
use App\Models\User;
use App\Support\Audit\AuditLogger;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Contracts\TwoFactorAuthenticationProvider;
use Laravel\Fortify\Fortify;

/** Checks a code from the authenticator app, or a recovery code, before a sensitive action. */
final class VerifySecondFactor
{
    private const ATTEMPTS_PER_MINUTE = 5;

    public function __construct(private TwoFactorAuthenticationProvider $provider, private AuditLogger $audit) {}

    /**
     * @throws ValidationException
     */
    public function handle(User $user, #[\SensitiveParameter] string $code): void
    {
        $limiter = 'second-factor:'.$user->id;

        if (RateLimiter::tooManyAttempts($limiter, self::ATTEMPTS_PER_MINUTE)) {
            throw ValidationException::withMessages(['code' => __('auth.throttle', ['seconds' => RateLimiter::availableIn($limiter)])]);
        }

        if ($user->hasEnabledTwoFactorAuthentication() && $this->isValid($user, trim($code))) {
            RateLimiter::clear($limiter);

            return;
        }

        RateLimiter::hit($limiter);
        $this->audit->record(AuditEvent::TwoFactorFailed, $user, subject: $user);

        throw ValidationException::withMessages(['code' => __('auth.challenge.invalid')]);
    }

    private function isValid(User $user, #[\SensitiveParameter] string $code): bool
    {
        if (preg_match('/^\d{6}$/', $code) === 1) {
            return $this->provider->verify(Fortify::currentEncrypter()->decrypt($user->two_factor_secret), $code);
        }

        foreach ($user->recoveryCodes() as $recoveryCode) {
            if (hash_equals($recoveryCode, $code)) {
                $user->replaceRecoveryCode($recoveryCode);

                return true;
            }
        }

        return false;
    }
}
