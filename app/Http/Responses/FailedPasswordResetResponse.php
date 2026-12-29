<?php

namespace App\Http\Responses;

use Laravel\Fortify\Contracts\FailedPasswordResetResponse as FailedPasswordResetResponseContract;
use Symfony\Component\HttpFoundation\Response;

/** A wrong link and an unknown address get the same error. */
final class FailedPasswordResetResponse implements FailedPasswordResetResponseContract
{
    public function toResponse($request): Response
    {
        return back()->withInput($request->only('email'))->withErrors(['email' => __('passwords.token')]);
    }
}
