<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Order of choice: the person, the choice made before sign-in, the company (see SetCompanyContext), then Indonesian. */
final class SetLocale
{
    public const LOCALES = ['id', 'en'];

    public function handle(Request $request, Closure $next): Response
    {
        $locale = self::chosen($request);

        app()->setLocale(in_array($locale, self::LOCALES, true) ? $locale : config('app.locale'));

        return $next($request);
    }

    public static function chosen(Request $request): ?string
    {
        return $request->user()?->locale ?? $request->session()->get('locale');
    }
}
