<?php

namespace Tests\Concerns;

use App\Support\TestDatabaseGuard;
use Closure;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Symfony\Component\Process\Process;

/**
 * For tests in which two database connections meet. The second connection sees committed rows only, so these
 * tests really write to lms_laravel_test and cannot use DatabaseTransactions.
 *
 * They mark what they create with "race-" addresses and "RACE-" company codes and remove it afterwards, and also
 * before each test in case an earlier run was cut off. Audit entries cannot be deleted, because the triggers
 * refuse it. TRUNCATE empties the whole table and leaves the triggers in place. Only the test account has the
 * right to do that, and the guard has checked the server and the account first.
 */
trait RunsConcurrently
{
    /** @var list<Process> */
    private array $workers = [];

    protected function setUpConcurrency(): void
    {
        TestDatabaseGuard::assertServer();
        $this->removeCommittedRows();
        $this->beforeApplicationDestroyed(function () {
            foreach ($this->workers as $worker) {
                $worker->stop(0);
            }

            DB::rollBack(0);
            $this->removeCommittedRows();
        });
    }

    /** Starts the action elsewhere and returns when that process is about to perform it. */
    private function startWorker(string $action, int $subjectId, int $actorId): Process
    {
        $worker = new Process([PHP_BINARY, base_path('tests/Support/concurrent-worker.php'), $action, (string) $subjectId, (string) $actorId], base_path(), timeout: 30);
        $worker->start();
        $this->workers[] = $worker;
        $this->waitFor(fn () => $this->connectionOf($worker) !== null || $worker->isTerminated(), $worker);
        $this->assertNotNull($this->connectionOf($worker), $worker->getOutput().$worker->getErrorOutput());

        return $worker;
    }

    /** The worker is held up by a lock when the server shows the same unfinished statement twice. */
    private function assertWaits(Process $worker): void
    {
        $previous = null;
        $waits = false;
        $this->waitFor(function () use ($worker, &$previous, &$waits) {
            $current = DB::selectOne("SELECT QUERY_ID AS id FROM information_schema.PROCESSLIST WHERE ID = ? AND COMMAND IN ('Query', 'Execute')", [$this->connectionOf($worker)])?->id;
            $waits = $current !== null && $current === $previous;
            $previous = $current;

            return $waits || $worker->isTerminated();
        }, $worker, pause: 200_000);

        $this->assertTrue($waits, 'The other connection did not wait: '.$worker->getOutput());
    }

    private function resultOf(Process $worker): string
    {
        $worker->wait();
        preg_match('/^result (.*)$/m', $worker->getOutput(), $match);

        return trim($match[1] ?? 'none '.$worker->getOutput().$worker->getErrorOutput());
    }

    private function connectionOf(Process $worker): ?int
    {
        return preg_match('/^connection (\d+)/m', $worker->getOutput(), $match) === 1 ? (int) $match[1] : null;
    }

    private function waitFor(Closure $condition, Process $worker, int $pause = 20_000): void
    {
        $end = microtime(true) + 8;

        while (! $condition()) {
            if (microtime(true) > $end) {
                throw new RuntimeException('The other process took too long: '.$worker->getOutput().$worker->getErrorOutput());
            }

            usleep($pause);
        }
    }

    private function removeCommittedRows(): void
    {
        DB::statement('TRUNCATE TABLE audit_logs');
        $companies = DB::table('companies')->where('code', 'like', 'RACE-%')->pluck('id');
        $users = DB::table('users')->where('email', 'like', 'race-%@example.com')->pluck('id');

        foreach (['company_membership_roles', 'company_memberships', 'invitation_roles', 'invitations', 'positions', 'departments'] as $table) {
            DB::table($table)->whereIn('company_id', $companies)->delete();
        }

        DB::table('platform_role_assignments')->whereIn('user_id', $users)->delete();
        DB::table('users')->whereIn('id', $users)->delete();
        DB::table('companies')->whereIn('id', $companies)->delete();
    }
}
