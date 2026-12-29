<?php

namespace Tests\Unit;

use App\Providers\AppServiceProvider;
use App\Support\TestDatabaseGuard;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Tests\TestCase;

class TestDatabaseGuardTest extends TestCase
{
    public function test_the_forced_test_settings_are_safe(): void
    {
        $this->assertSame([], TestDatabaseGuard::violations($this->app));
    }

    #[DataProvider('unsafeSettings')]
    public function test_unsafe_settings_are_refused(string $key, mixed $value): void
    {
        config([$key => $value]);
        $this->assertFalse(TestDatabaseGuard::isSafe($this->app));
        $this->expectException(RuntimeException::class);
        TestDatabaseGuard::assertSafe($this->app);
    }

    /**
     * @return array<string, array{string, mixed}>
     */
    public static function unsafeSettings(): array
    {
        $c = 'database.connections.mariadb.';

        return [
            'sqlite' => ['database.default', 'sqlite'],
            'mysql' => ['database.default', 'mysql'],
            'development' => [$c.'database', 'lms_laravel'],
            'similar name' => [$c.'database', 'lms_laravel_test_2'],
            'url' => [$c.'url', 'mysql://x@127.0.0.1/lms_laravel'],
            'other host' => [$c.'host', 'db.example.com'],
            'other port' => [$c.'port', '3307'],
            'development account' => [$c.'username', 'lms_dev'],
            'root' => [$c.'username', 'root'],
            'write host' => [$c.'write', ['host' => 'db.example.com']],
        ];
    }

    public function test_other_environments_are_refused(): void
    {
        foreach (['local', 'production'] as $environment) {
            $this->app['env'] = $environment;
            $this->assertFalse(TestDatabaseGuard::isSafe($this->app));
        }
    }

    public function test_the_ordinary_environment_file_is_refused(): void
    {
        $this->app->loadEnvironmentFrom('.env');

        $this->assertContains('.env.testing is not loaded', TestDatabaseGuard::violations($this->app));
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @param  list<string>  $schemas
     */
    #[DataProvider('servers')]
    public function test_the_answer_of_the_server_is_checked(bool $safe, array $overrides, array $schemas = ['information_schema', 'lms_laravel_test']): void
    {
        $server = [...['name' => 'lms_laravel_test', 'account' => 'lms_test@127.0.0.1', 'port' => 3306, 'version' => '10.11.20-MariaDB'], ...$overrides];

        $this->assertSame($safe, TestDatabaseGuard::serverViolations($server, $schemas) === []);
    }

    /**
     * @return array<string, array{0: bool, 1: array<string, mixed>, 2?: list<string>}>
     */
    public static function servers(): array
    {
        return [
            'expected server' => [true, []],
            'empty test schema of XAMPP' => [true, [], ['information_schema', 'test', 'lms_laravel_test']],
            'Linux build' => [true, ['version' => '10.11.20-MariaDB-ubu2204']],
            'other patch release' => [false, ['version' => '10.11.201-MariaDB']],
            'other series' => [false, ['version' => '11.4.14-MariaDB']],
            'MySQL' => [false, ['version' => '8.4.3']],
            'development database' => [false, ['name' => 'lms_laravel']],
            'no database' => [false, ['name' => null]],
            'anonymous account' => [false, ['account' => '@localhost']],
            'root' => [false, ['account' => 'root@localhost']],
            'other port' => [false, ['port' => 3307]],
            'development database is visible' => [false, [], ['lms_laravel_test', 'lms_laravel']],
        ];
    }

    public function test_destructive_commands_are_blocked_when_unsafe(): void
    {
        DB::shouldReceive('connection')->never();
        config(['database.connections.mariadb.database' => 'lms_laravel']);
        (new AppServiceProvider($this->app))->boot();
        foreach (['migrate:fresh', 'migrate:refresh', 'migrate:reset', 'migrate:rollback', 'db:wipe'] as $command) {
            $this->assertSame(1, Artisan::call($command, ['--force' => true]), $command);
            $this->assertStringContainsString('prohibited', Artisan::output());
        }
    }
}
