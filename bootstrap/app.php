<?php

use App\Http\Middleware\EndIdlePlatformSession;
use App\Http\Middleware\EnsureSuperAdmin;
use App\Http\Middleware\EnsureTwoFactorIsEnrolled;
use App\Http\Middleware\EnterBreakGlass;
use App\Http\Middleware\SecurityHeaders;
use App\Http\Middleware\SetCompanyContext;
use App\Http\Middleware\SetLocale;
use Illuminate\Auth\Middleware\EnsureEmailIsVerified;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\View\Middleware\ShareErrorsFromSession;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        // Links in emails contain the host of the request, so only the configured host is accepted.
        $middleware->trustHosts();
        $middleware->authenticateSessions();
        $middleware->redirectUsersTo('/home');

        $middleware->web(append: [EndIdlePlatformSession::class], prepend: [SecurityHeaders::class, SetLocale::class]);

        // The language is set before the CSRF check, so that its error page is translated too.
        $middleware->appendToPriorityList(ShareErrorsFromSession::class, SetLocale::class);

        // These checks run in this order and before route model binding, which needs the company context.
        foreach ([
            EndIdlePlatformSession::class,
            EnsureEmailIsVerified::class,
            EnsureSuperAdmin::class,
            EnsureTwoFactorIsEnrolled::class,
            SetCompanyContext::class,
            EnterBreakGlass::class,
        ] as $check) {
            $middleware->prependToPriorityList(SubstituteBindings::class, $check);
        }
    })
    ->withExceptions(function (Exceptions $exceptions) {
        // A rejected code must not stay in the session. Laravel leaves out passwords by their usual names.
        $exceptions->dontFlash(['code', 'recovery_code', 'email_password', 'new_password', 'new_password_confirmation']);
    })->create();
