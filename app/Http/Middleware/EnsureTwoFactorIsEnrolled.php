<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class EnsureTwoFactorIsEnrolled
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user->hasEnabledTwoFactorAuthentication() && $user->requiresTwoFactor()) {
            return redirect()->route('account.security')->with('warning', __('account.two_factor.required_notice'));
        }

        return $next($request);
    }
}
