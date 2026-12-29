<?php

namespace Tests;

use App\Support\TestDatabaseGuard;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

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
}
