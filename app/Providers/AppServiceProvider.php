<?php

namespace App\Providers;

use App\Support\TestDatabaseGuard;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\ServiceProvider;
use Laravel\Fortify\Fortify;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Fortify's routes stay off until authentication is built. Without this, sign-in,
     * registration and passkey addresses work as soon as the package is installed.
     */
    public function register(): void
    {
        Fortify::ignoreRoutes();
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        DB::prohibitDestructiveCommands(! TestDatabaseGuard::isSafe($this->app));
    }
}
