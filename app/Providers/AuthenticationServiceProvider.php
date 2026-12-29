<?php

namespace App\Providers;

use App\Actions\Account\ResetUserPassword;
use App\Http\Responses\FailedPasswordResetResponse;
use App\Http\Responses\FailedTwoFactorLoginResponse;
use App\Http\Responses\PasswordResetLinkResponse;
use App\Http\Responses\VerificationLinkSentResponse;
use App\Listeners\RecordAuthenticationEvents;
use App\Support\Authentication\ActiveUserProvider;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Laravel\Fortify\Contracts;
use Laravel\Fortify\Fortify;

class AuthenticationServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(Contracts\SuccessfulPasswordResetLinkRequestResponse::class, PasswordResetLinkResponse::class);
        $this->app->bind(Contracts\FailedPasswordResetLinkRequestResponse::class, PasswordResetLinkResponse::class);
        $this->app->bind(Contracts\FailedPasswordResetResponse::class, FailedPasswordResetResponse::class);
        $this->app->bind(Contracts\FailedTwoFactorLoginResponse::class, FailedTwoFactorLoginResponse::class);
        $this->app->bind(Contracts\EmailVerificationNotificationSentResponse::class, VerificationLinkSentResponse::class);
    }

    public function boot(): void
    {
        Auth::provider('active-eloquent', fn ($app, array $config) => new ActiveUserProvider($app['hash'], $config['model']));

        // bcrypt uses the first 72 bytes only, so a longer password would not add protection.
        Password::defaults(fn () => Password::min(12)->max(72)->uncompromised());

        Event::subscribe(RecordAuthenticationEvents::class);

        $this->configureFortify();
        $this->configureRateLimits();
    }

    private function configureFortify(): void
    {
        Fortify::loginView('auth.login');
        Fortify::requestPasswordResetLinkView('auth.forgot-password');
        Fortify::resetPasswordView('auth.reset-password');
        Fortify::verifyEmailView('auth.verify-email');
        Fortify::confirmPasswordView('auth.confirm-password');
        Fortify::twoFactorChallengeView('auth.two-factor-challenge');
        Fortify::resetUserPasswordsUsing(ResetUserPassword::class);
    }

    /** Failed sign-ins are also limited to five a minute for each account and address, by Fortify itself. */
    private function configureRateLimits(): void
    {
        RateLimiter::for('sign-in', fn (Request $request) => Limit::perMinute(30)->by('sign-in:'.$request->ip()));

        RateLimiter::for('two-factor', fn (Request $request) => [
            Limit::perMinute(5)->by('two-factor-minute:'.$request->session()->get('login.id')),
            Limit::perHour(20)->by('two-factor-hour:'.$request->session()->get('login.id')),
        ]);

        RateLimiter::for('password-reset', fn (Request $request) => [
            Limit::perMinute(5)->by('password-reset-ip:'.$request->ip()),
            Limit::perHour(10)->by('password-reset-email:'.hash('sha256', Str::lower((string) $request->string('email')))),
        ]);

        // Every invitation is an email to someone outside, so one account can send only so many.
        RateLimiter::for('invitations', fn (Request $request) => [
            Limit::perMinute(10)->by('invitations-minute:'.$request->user()?->id),
            Limit::perHour(100)->by('invitations-hour:'.$request->user()?->id),
        ]);

        RateLimiter::for('invitation-links', fn (Request $request) => Limit::perMinute(20)->by('invitation-links:'.$request->ip()));

        RateLimiter::for('sensitive', fn (Request $request) => Limit::perMinute(6)->by('sensitive:'.($request->user()?->id ?? $request->ip())));
    }
}
