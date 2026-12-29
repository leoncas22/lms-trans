<?php

namespace Tests;

use App\Support\TestDatabaseGuard;
use Illuminate\Contracts\Validation\UncompromisedVerifier;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Tests\Concerns\FakeUncompromisedVerifier;

abstract class TestCase extends BaseTestCase
{
    private static bool $serverChecked = false;

    public function createApplication(): Application
    {
        $app = parent::createApplication();

        TestDatabaseGuard::assertSafe($app);

        return $app;
    }

    /**
     * @return array<class-string, class-string>
     */
    protected function setUpTraits(): array
    {
        $databaseTraits = [
            RefreshDatabase::class, LazilyRefreshDatabase::class, DatabaseMigrations::class,
            DatabaseTruncation::class, DatabaseTransactions::class,
        ];

        if (! self::$serverChecked && array_intersect($databaseTraits, class_uses_recursive(static::class)) !== []) {
            TestDatabaseGuard::assertServer();
            self::$serverChecked = true;
        }

        return parent::setUpTraits();
    }

    protected function setUp(): void
    {
        parent::setUp();

        // The breach check calls an external service. Tests decide its answer and never contact it.
        $this->app->instance(UncompromisedVerifier::class, new FakeUncompromisedVerifier);
    }

    /** In production every request starts with new scoped services. A test runs several requests in one application. */
    public function call($method, $uri, $parameters = [], $cookies = [], $files = [], $server = [], $content = null)
    {
        try {
            return parent::call($method, $uri, $parameters, $cookies, $files, $server, $content);
        } finally {
            $this->app?->forgetScopedInstances();
        }
    }
}
