<?php

namespace App\Providers;

use App\Enums\CompanyRole;
use App\Http\Middleware\EnsureSuperAdmin;
use App\Http\Middleware\EnsureTwoFactorIsEnrolled;
use App\Http\Middleware\SetCompanyContext;
use App\Models\User;
use App\Support\Tenancy\CompanyContext;
use App\Support\TestDatabaseGuard;
use Illuminate\Auth\Middleware\EnsureEmailIsVerified;
use Illuminate\Foundation\Console\ServeCommand;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Laravel\Fortify\Fortify;
use Livewire\Livewire;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Fortify's own routes stay off for good. They would add registration, passkeys and addresses
     * that return secrets. The addresses in use are in routes/web/auth.php.
     */
    public function register(): void
    {
        Fortify::ignoreRoutes();

        $this->app->scoped(CompanyContext::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        DB::prohibitDestructiveCommands(! TestDatabaseGuard::isSafe($this->app));

        $this->defineAreaGates();

        // Lets the local web server load the GD extension the way start-local.cmd asks for it.
        ServeCommand::$passthroughVariables[] = 'PHP_INI_SCAN_DIR';

        // Livewire posts to its own address. These checks of the page's route run there as well.
        Livewire::addPersistentMiddleware([
            EnsureEmailIsVerified::class,
            EnsureSuperAdmin::class,
            EnsureTwoFactorIsEnrolled::class,
            SetCompanyContext::class,
        ]);
    }

    /** Entry to an area only. Policies decide about each record inside it. */
    private function defineAreaGates(): void
    {
        $holds = function (User $user, CompanyRole ...$roles): bool {
            $context = $this->app->make(CompanyContext::class);

            return ! $context->isEmpty() && $context->covers($user, $context->idOrFail()) && $context->hasRole(...$roles);
        };

        Gate::define('enter-administration', fn (User $user) => $holds($user, CompanyRole::CompanyAdmin, CompanyRole::Trainer));
        Gate::define('enter-learning', fn (User $user) => $holds($user, CompanyRole::Employee));
        Gate::define('operate-platform', fn (User $user) => $user->isSuperAdmin());
    }
}
