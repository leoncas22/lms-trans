<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class DatabaseIsolationTest extends TestCase
{
    use DatabaseTransactions;

    public function test_tests_write_to_the_test_database(): void
    {
        $user = User::factory()->create();

        $this->assertSame('lms_laravel_test', DB::scalar('SELECT DATABASE()'));
        $this->assertSame('lms_test@127.0.0.1', DB::scalar('SELECT CURRENT_USER()'));
        $this->assertDatabaseHas('users', ['id' => $user->id]);
    }

    public function test_the_test_account_cannot_read_the_development_database(): void
    {
        $this->expectException(QueryException::class);
        $this->expectExceptionMessage('command denied');

        DB::select('SELECT 1 FROM `lms_laravel`.`users` LIMIT 1');
    }
}
