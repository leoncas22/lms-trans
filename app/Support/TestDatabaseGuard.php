<?php

namespace App\Support;

use Illuminate\Contracts\Foundation\Application;
use Illuminate\Support\Facades\DB;
use RuntimeException;

final class TestDatabaseGuard
{
    public const DATABASE = 'lms_laravel_test';

    public const USERNAME = 'lms_test';

    public const HOST = '127.0.0.1';

    public const PORT = '3306';

    public const VERSION = '10.11.20';

    /**
     * Checks settings only. It never opens a connection.
     *
     * @return list<string>
     */
    public static function violations(Application $app): array
    {
        $config = $app->make('config');
        $connection = (array) $config->get('database.connections.mariadb', []);

        return array_keys(array_filter([
            'environment is not testing' => ! $app->environment('testing'),
            '.env.testing is not loaded' => $app->environmentFile() !== '.env.testing',
            'configuration is cached' => $app->configurationIsCached(),
            'default connection is not mariadb' => $config->get('database.default') !== 'mariadb',
            'DB_URL is set' => filled($connection['url'] ?? null),
            'read or write hosts are set' => isset($connection['read']) || isset($connection['write']),
            'host is not '.self::HOST => ($connection['host'] ?? null) !== self::HOST,
            'port is not '.self::PORT => (string) ($connection['port'] ?? '') !== self::PORT,
            'database is not '.self::DATABASE => ($connection['database'] ?? null) !== self::DATABASE,
            'account is not '.self::USERNAME => ($connection['username'] ?? null) !== self::USERNAME,
        ]));
    }

    public static function isSafe(Application $app): bool
    {
        return self::violations($app) === [];
    }

    public static function assertSafe(Application $app): void
    {
        self::refuseIf(self::violations($app));
    }

    /**
     * Asks the server who and what it is, before the first destructive test operation.
     */
    public static function assertServer(): void
    {
        $server = DB::selectOne('SELECT DATABASE() AS name, CURRENT_USER() AS account, @@port AS port, VERSION() AS version');
        $schemas = array_column(DB::select('SELECT SCHEMA_NAME AS name FROM information_schema.SCHEMATA'), 'name');

        self::refuseIf(self::serverViolations((array) $server, $schemas));
    }

    /**
     * MariaDB gives every account access to its empty "test" database, so that one is tolerated.
     *
     * @param  array{name: ?string, account: string, port: int|string, version: string}  $server
     * @param  list<string>  $visibleSchemas
     * @return list<string>
     */
    public static function serverViolations(array $server, array $visibleSchemas): array
    {
        $isBaseline = preg_match('/^'.preg_quote(self::VERSION, '/').'(?!\d).*MariaDB/i', $server['version']) === 1;
        $otherSchemas = array_diff($visibleSchemas, [self::DATABASE, 'information_schema', 'test']);

        return array_keys(array_filter([
            'server reports another database' => $server['name'] !== self::DATABASE,
            'server reports another account' => $server['account'] !== self::USERNAME.'@'.self::HOST,
            'server reports another port' => (string) $server['port'] !== self::PORT,
            'server is not MariaDB '.self::VERSION => ! $isBaseline,
            'account can see other databases' => $otherSchemas !== [],
        ]));
    }

    /**
     * @param  list<string>  $violations
     */
    private static function refuseIf(array $violations): void
    {
        if ($violations !== []) {
            throw new RuntimeException('Tests stopped to protect the database: '.implode('; ', $violations).'.');
        }
    }
}
