<?php

namespace App\Http\Responses;

use Laravel\Fortify\Contracts\FailedTwoFactorLoginResponse as FailedTwoFactorLoginResponseContract;
use Symfony\Component\HttpFoundation\Response;

final class FailedTwoFactorLoginResponse implements FailedTwoFactorLoginResponseContract
{
    public function toResponse($request): Response
    {
        return $request->filled('recovery_code')
            ? redirect()->route('two-factor.recovery')->withErrors(['recovery_code' => __('auth.recovery.invalid')])
            : redirect()->route('two-factor.login')->withErrors(['code' => __('auth.challenge.invalid')]);
    }
}
