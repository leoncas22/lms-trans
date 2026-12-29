<?php

use App\Enums\BreakGlassArea;
use App\Http\Controllers\Platform\BreakGlassAreaController;
use App\Http\Controllers\Platform\BreakGlassController;
use App\Http\Controllers\Platform\BreakGlassStepController;
use App\Http\Controllers\Platform\CompanyAdministratorController;
use App\Http\Controllers\Platform\CompanyController;
use App\Http\Controllers\Platform\CompanyLogoController;
use App\Http\Controllers\Platform\PlatformHomeController;
use App\Http\Middleware\EnsureSuperAdmin;
use App\Http\Middleware\EnsureTwoFactorIsEnrolled;
use App\Http\Middleware\EnterBreakGlass;
use Illuminate\Support\Facades\Route;

Route::prefix('/platform')->name('platform.')->middleware(['auth', 'verified', EnsureSuperAdmin::class, EnsureTwoFactorIsEnrolled::class])->group(function () {
    Route::get('/', PlatformHomeController::class)->name('home');
    Route::view('/accounts', 'platform.accounts')->name('accounts');

    Route::prefix('/companies')->name('companies.')->group(function () {
        Route::get('/', [CompanyController::class, 'index'])->name('index');
        // Giving someone administrator rights needs a password typed a short while ago.
        Route::get('/create', [CompanyController::class, 'create'])->middleware('password.confirm')->name('create');
        Route::post('/', [CompanyController::class, 'store'])->middleware(['password.confirm', 'throttle:invitations'])->name('store');
        Route::get('/{company}', [CompanyController::class, 'show'])->name('show');
        Route::get('/{company}/edit', [CompanyController::class, 'edit'])->name('edit');
        Route::put('/{company}', [CompanyController::class, 'update'])->name('update');
        Route::post('/{company}/status', [CompanyController::class, 'changeStatus'])->name('status');

        Route::get('/{company}/logo', [CompanyLogoController::class, 'show'])->name('logo');
        Route::post('/{company}/logo', [CompanyLogoController::class, 'store'])->middleware('throttle:sensitive')->name('logo.store');
        Route::delete('/{company}/logo', [CompanyLogoController::class, 'destroy'])->name('logo.destroy');

        Route::middleware('password.confirm')->group(function () {
            Route::get('/{company}/administrators', [CompanyAdministratorController::class, 'index'])->name('administrators.index');
            Route::post('/{company}/administrators', [CompanyAdministratorController::class, 'store'])->middleware('throttle:invitations')->name('administrators.store');
            Route::post('/{company}/administrators/{administrator}/suspend', [CompanyAdministratorController::class, 'suspend'])->name('administrators.suspend');
            Route::post('/{company}/administrators/{administrator}/reactivate', [CompanyAdministratorController::class, 'reactivate'])->name('administrators.reactivate');
            Route::post('/{company}/administrators/{administrator}/revoke', [CompanyAdministratorController::class, 'revoke'])->name('administrators.revoke');
            Route::post('/{company}/invitations/{invitation}/resend', [CompanyAdministratorController::class, 'resend'])->middleware('throttle:invitations')->name('invitations.resend');
            Route::post('/{company}/invitations/{invitation}/revoke', [CompanyAdministratorController::class, 'revokeInvitation'])->name('invitations.revoke');
        });
    });

    Route::prefix('/break-glass')->name('break-glass.')->group(function () {
        Route::get('/', [BreakGlassController::class, 'index'])->name('index');
        Route::get('/create', [BreakGlassController::class, 'create'])->name('create');
        Route::post('/', [BreakGlassController::class, 'store'])->middleware('throttle:sensitive')->name('store');
        Route::get('/{grant}', [BreakGlassController::class, 'show'])->name('show');

        Route::post('/{grant}/decide', [BreakGlassStepController::class, 'decide'])->name('decide');
        Route::post('/{grant}/start', [BreakGlassStepController::class, 'start'])->middleware('throttle:sensitive')->name('start');
        Route::post('/{grant}/end', [BreakGlassStepController::class, 'end'])->name('end');
        Route::post('/{grant}/revoke', [BreakGlassStepController::class, 'revoke'])->name('revoke');
        Route::post('/{grant}/review', [BreakGlassStepController::class, 'review'])->name('review');

        // Company data. GET only, without Livewire, and every view is recorded.
        Route::get('/{grant}/people', [BreakGlassAreaController::class, 'people'])->middleware(EnterBreakGlass::class.':'.BreakGlassArea::People->value)->name('people');
        Route::get('/{grant}/audit', [BreakGlassAreaController::class, 'audit'])->middleware(EnterBreakGlass::class.':'.BreakGlassArea::Audit->value)->name('audit');
    });
});
