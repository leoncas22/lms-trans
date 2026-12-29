<?php

use App\Http\Controllers\Account\EmailChangeController;
use App\Http\Controllers\Account\InvitationAcceptanceController;
use App\Http\Controllers\Account\LanguageController;
use App\Http\Controllers\Account\PasswordController;
use App\Http\Controllers\Account\ProfileController;
use App\Http\Controllers\Account\RecoveryCodeChallengeController;
use App\Http\Middleware\EnsureChallengedAccountIsActive;
use App\Http\Middleware\EnsureTwoFactorIsEnrolled;
use Illuminate\Support\Facades\Route;
use Laravel\Fortify\Http\Controllers\AuthenticatedSessionController;
use Laravel\Fortify\Http\Controllers\ConfirmablePasswordController;
use Laravel\Fortify\Http\Controllers\EmailVerificationNotificationController;
use Laravel\Fortify\Http\Controllers\EmailVerificationPromptController;
use Laravel\Fortify\Http\Controllers\NewPasswordController;
use Laravel\Fortify\Http\Controllers\PasswordResetLinkController;
use Laravel\Fortify\Http\Controllers\TwoFactorAuthenticatedSessionController;
use Laravel\Fortify\Http\Controllers\VerifyEmailController;

/*
 * Fortify's controllers under explicit addresses. Compare this file with Fortify's own route file when
 * updating the package. Registration, passkeys and the endpoints that return secrets are left out on purpose.
 */

Route::post('/language', LanguageController::class)->name('language.update');
Route::view('/session-expired', 'auth.session-expired')->name('session.expired');

// The address with the token is opened once and leaves at once. The page itself has an address without it.
Route::middleware('throttle:invitation-links')->group(function () {
    Route::get('/invitations/{token}', [InvitationAcceptanceController::class, 'open'])->name('invitations.open');
    Route::get('/invitation', [InvitationAcceptanceController::class, 'show'])->name('invitation.show');
    Route::post('/invitation/accept', [InvitationAcceptanceController::class, 'accept'])->middleware('auth')->name('invitation.accept');
    Route::post('/invitation/register', [InvitationAcceptanceController::class, 'register'])->name('invitation.register');
});

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/login', [AuthenticatedSessionController::class, 'store'])->middleware('throttle:sign-in')->name('login.store');

    Route::get('/forgot-password', [PasswordResetLinkController::class, 'create'])->name('password.request');
    Route::post('/forgot-password', [PasswordResetLinkController::class, 'store'])->middleware('throttle:password-reset')->name('password.email');
    Route::get('/reset-password/{token}', [NewPasswordController::class, 'create'])->name('password.reset');
    Route::post('/reset-password', [NewPasswordController::class, 'store'])->middleware('throttle:password-reset')->name('password.update');

    Route::middleware(EnsureChallengedAccountIsActive::class)->group(function () {
        Route::get('/two-factor-challenge', [TwoFactorAuthenticatedSessionController::class, 'create'])->name('two-factor.login');
        Route::get('/two-factor-challenge/recovery', RecoveryCodeChallengeController::class)->name('two-factor.recovery');
        Route::post('/two-factor-challenge', [TwoFactorAuthenticatedSessionController::class, 'store'])->middleware('throttle:two-factor')->name('two-factor.login.store');
    });
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');

    Route::get('/email/verify', EmailVerificationPromptController::class)->name('verification.notice');
    Route::get('/email/verify/{id}/{hash}', VerifyEmailController::class)->middleware(['signed', 'throttle:sensitive'])->name('verification.verify');
    Route::post('/email/verification-notification', [EmailVerificationNotificationController::class, 'store'])->middleware('throttle:sensitive')->name('verification.send');

    Route::get('/user/confirm-password', [ConfirmablePasswordController::class, 'show'])->name('password.confirm');
    Route::post('/user/confirm-password', [ConfirmablePasswordController::class, 'store'])->middleware('throttle:sensitive')->name('password.confirm.store');

    Route::middleware(['verified', EnsureTwoFactorIsEnrolled::class])->group(function () {
        Route::get('/account/profile', [ProfileController::class, 'edit'])->name('account.profile');
        Route::put('/account/profile', [ProfileController::class, 'update'])->name('account.profile.update');
        Route::post('/account/email', [EmailChangeController::class, 'store'])->middleware('throttle:sensitive')->name('account.email.store');
        Route::delete('/account/email', [EmailChangeController::class, 'destroy'])->name('account.email.destroy');
        Route::get('/account/email/{hash}', [EmailChangeController::class, 'confirm'])->middleware(['signed', 'throttle:sensitive'])->name('account.email.confirm');
        Route::put('/account/password', PasswordController::class)->middleware('throttle:sensitive')->name('account.password.update');
    });

    Route::view('/account/security', 'account.security')->middleware(['verified', 'password.confirm'])->name('account.security');
});
