<?php

use App\Http\Controllers\Organization\CompanyAuditController;
use App\Http\Controllers\Organization\CompanyBreakGlassController;
use App\Http\Controllers\Organization\CompanyHomeController;
use App\Http\Controllers\Organization\CompanyLogoController;
use App\Http\Controllers\Organization\CompanySelectionController;
use App\Http\Controllers\Organization\DepartmentController;
use App\Http\Controllers\Organization\HomeController;
use App\Http\Controllers\Organization\InvitationController;
use App\Http\Controllers\Organization\MemberController;
use App\Http\Controllers\Organization\MemberRoleController;
use App\Http\Controllers\Organization\PositionController;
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
        Route::get('/logo', CompanyLogoController::class)->name('logo');

        Route::get('/admin/members', [MemberController::class, 'index'])->name('members.index');
        Route::get('/admin/members/{member}/edit', [MemberController::class, 'edit'])->name('members.edit');
        Route::put('/admin/members/{member}', [MemberController::class, 'update'])->name('members.update');
        Route::post('/admin/members/{member}/suspend', [MemberController::class, 'suspend'])->name('members.suspend');
        Route::post('/admin/members/{member}/reactivate', [MemberController::class, 'reactivate'])->name('members.reactivate');
        Route::middleware('password.confirm')->group(function () {
            Route::get('/admin/members/{member}/roles', [MemberRoleController::class, 'edit'])->name('members.roles.edit');
            Route::put('/admin/members/{member}/roles', [MemberRoleController::class, 'update'])->name('members.roles.update');
        });

        Route::get('/admin/invitations', [InvitationController::class, 'index'])->name('invitations.index');
        Route::get('/admin/invitations/create', [InvitationController::class, 'create'])->name('invitations.create');
        Route::post('/admin/invitations', [InvitationController::class, 'store'])->middleware('throttle:invitations')->name('invitations.store');
        Route::post('/admin/invitations/{invitation}/resend', [InvitationController::class, 'resend'])->middleware('throttle:invitations')->name('invitations.resend');
        Route::post('/admin/invitations/{invitation}/revoke', [InvitationController::class, 'revoke'])->name('invitations.revoke');

        foreach (['department' => DepartmentController::class, 'position' => PositionController::class] as $record => $controller) {
            Route::resource("/admin/{$record}s", $controller)->only(['index', 'create', 'store', 'edit', 'update'])->names("{$record}s");
            Route::post("/admin/{$record}s/{{$record}}/archive", [$controller, 'archive'])->name("{$record}s.archive");
            Route::post("/admin/{$record}s/{{$record}}/restore", [$controller, 'restore'])->name("{$record}s.restore");
        }

        Route::get('/admin/audit', CompanyAuditController::class)->name('audit.index');

        Route::get('/admin/break-glass', CompanyBreakGlassController::class)->name('break-glass.index');
        Route::post('/admin/break-glass/{grant}/decide', [BreakGlassStepController::class, 'decide'])->name('break-glass.decide');
        Route::post('/admin/break-glass/{grant}/revoke', [BreakGlassStepController::class, 'revoke'])->name('break-glass.revoke');
        Route::post('/admin/break-glass/{grant}/review', [BreakGlassStepController::class, 'review'])->name('break-glass.review');
    });
});
