<?php

namespace App\Http\Responses;

use Laravel\Fortify\Contracts\EmailVerificationNotificationSentResponse;
use Symfony\Component\HttpFoundation\Response;

final class VerificationLinkSentResponse implements EmailVerificationNotificationSentResponse
{
    public function toResponse($request): Response
    {
        return back()->with('status', __('auth.verify.sent'));
    }
}
