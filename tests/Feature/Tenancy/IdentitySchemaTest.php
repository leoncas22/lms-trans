<?php

namespace Tests\Feature\Tenancy;

use App\Enums\AuditEvent;
use App\Enums\CompanyRole;
use App\Models\BreakGlassGrant;
use App\Models\Concerns\BelongsToCompany;
use App\Models\User;
use App\Support\Audit\AuditLogger;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Concerns\CreatesIdentities;
use Tests\TestCase;

class IdentitySchemaTest extends TestCase
{
    use CreatesIdentities, DatabaseTransactions;

    /** Reviewed exceptions, listed in docs/DATABASE-ERD.md section 6. */
    private const TABLES_WITHOUT_THE_TRAIT = ['break_glass_grants', 'audit_logs'];

    public function test_every_table_uses_innodb_and_the_agreed_collation(): void
    {
        $wrong = DB::select(
            'SELECT TABLE_NAME AS name FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND (ENGINE <> ? OR TABLE_COLLATION <> ?)',
            ['InnoDB', 'utf8mb4_unicode_ci'],
        );

        $this->assertSame([], array_column($wrong, 'name'));
    }

    public function test_every_company_owned_table_requires_a_company_and_its_model_is_scoped(): void
    {
        $columns = DB::select(
            'SELECT TABLE_NAME AS name, IS_NULLABLE AS nullable FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND COLUMN_NAME = ?',
            ['company_id'],
        );
        $scopedTables = collect(File::files(app_path('Models')))
            ->map(fn ($file) => 'App\\Models\\'.$file->getFilenameWithoutExtension())
            ->filter(fn (string $class) => in_array(BelongsToCompany::class, class_uses_recursive($class), true))
            ->map(fn (string $class) => (new $class)->getTable());

        $this->assertNotEmpty($scopedTables);
        foreach ($columns as $column) {
            if (in_array($column->name, self::TABLES_WITHOUT_THE_TRAIT, true)) {
                continue;
            }

            $this->assertSame('NO', $column->nullable, "{$column->name}.company_id must not be nullable");
            $this->assertContains($column->name, $scopedTables, "The model of {$column->name} must use BelongsToCompany");
        }
    }

    public function test_a_person_cannot_have_two_memberships_in_one_company(): void
    {
        $membership = $this->member($this->company());

        $this->expectException(QueryException::class);
        $this->expectExceptionMessage('Duplicate entry');

        $this->member($membership->company, CompanyRole::Trainer, $membership->user);
    }

    public function test_the_database_rejects_a_role_that_points_at_a_membership_of_another_company(): void
    {
        $membership = $this->member($this->company());
        $other = $this->company('PT Contoh B');

        $this->expectException(QueryException::class);
        $this->expectExceptionMessage('foreign key constraint fails');

        DB::table('company_membership_roles')->insert([
            'company_id' => $other->id, 'company_membership_id' => $membership->id,
            'role' => 'TRAINER', 'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    public function test_the_database_rejects_a_platform_role_inside_a_company(): void
    {
        $membership = $this->member($this->company());

        $this->expectException(QueryException::class);

        DB::table('company_membership_roles')->insert([
            'company_id' => $membership->company_id, 'company_membership_id' => $membership->id,
            'role' => 'SUPER_ADMIN', 'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    #[TestWith(['UPDATE audit_logs SET event = "changed" WHERE id = ?'])]
    #[TestWith(['DELETE FROM audit_logs WHERE id = ?'])]
    public function test_the_database_refuses_changes_to_audit_entries(string $sql): void
    {
        $entry = app(AuditLogger::class)->record(AuditEvent::LoginSucceeded, actor: User::factory()->create());

        $this->expectException(QueryException::class);
        $this->expectExceptionMessage('audit_logs is append only');

        DB::statement($sql, [$entry->id]);
    }

    #[TestWith([['duration_minutes' => 61]])]
    #[TestWith([['duration_minutes' => 31, 'is_emergency' => true]])]
    #[TestWith([['access_level' => 'READ_WRITE']])]
    public function test_the_database_rejects_break_glass_grants_beyond_the_limits(array $attributes): void
    {
        $this->expectException(QueryException::class);

        BreakGlassGrant::factory()->for($this->company())->for($this->superAdmin(), 'requester')->create($attributes);
    }
}
