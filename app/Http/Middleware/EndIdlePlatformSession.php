<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Date;
use Symfony\Component\HttpFoundation\Response;

/** Super admins are signed out after 30 idle minutes. Everyone else follows SESSION_LIFETIME. */
final class EndIdlePlatformSession
{
    private const IDLE_SECONDS = 30 * 60;

    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->user()?->isSuperAdmin()) {
            return $next($request);
        }

        $now = Date::now()->unix();

        if ($now - $request->session()->get('platform_last_seen_at', $now) > self::IDLE_SECONDS) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('session.expired');
        }

        $request->session()->put('platform_last_seen_at', $now);

        return $next($request);
    }
}
