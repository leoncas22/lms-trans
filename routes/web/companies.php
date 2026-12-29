<?php

use App\Http\Controllers\Organization\CompanyBreakGlassController;
use App\Http\Controllers\Organization\CompanyHomeController;
use App\Http\Controllers\Organization\CompanySelectionController;
use App\Http\Controllers\Organization\HomeController;
use App\Http\Controllers\Organization\MemberController;
use App\Http\Controllers\Platform\BreakGlassStepController;
use App\Http\Middleware\EnsureTwoFactorIsEnrolled;
use App\Http\Middleware\SetCompanyContext;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/home');

Route::middleware(['auth', 'verified', EnsureTwoFactorIsEnrolled::class])->group(function () {
    Route::get('/home', HomeController::class)->name('home');
    Route::get('/companies', [CompanySelectionController::class, 'index'])->name('companies.index');
    Route::post('/companies/{company}/select', [CompanySelectionController::class, 'store'])->name('companies.select');

    Route::prefix('/c/{company}')->middleware(SetCompanyContext::class)->name('company.')->group(function () {
        Route::get('/', CompanyHomeController::class)->name('home');
        Route::get('/members/{member}', [MemberController::class, 'show'])->name('members.show');
        Route::get('/admin/members', [MemberController::class, 'index'])->name('members.index');

        Route::get('/admin/break-glass', CompanyBreakGlassController::class)->name('break-glass.index');
        Route::post('/admin/break-glass/{grant}/decide', [BreakGlassStepController::class, 'decide'])->name('break-glass.decide');
        Route::post('/admin/break-glass/{grant}/revoke', [BreakGlassStepController::class, 'revoke'])->name('break-glass.revoke');
        Route::post('/admin/break-glass/{grant}/review', [BreakGlassStepController::class, 'review'])->name('break-glass.review');
    });
});
