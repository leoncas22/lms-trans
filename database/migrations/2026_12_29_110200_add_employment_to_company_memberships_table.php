<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('company_memberships', function (Blueprint $table) {
            $table->foreignId('department_id')->nullable()->after('employee_number');
            $table->foreignId('position_id')->nullable()->after('department_id');
            $table->string('employment_status', 30)->nullable()->after('position_id');
            $table->date('hired_on')->nullable()->after('employment_status');

            $table->foreign(['company_id', 'department_id'], 'memberships_department_fk')
                ->references(['company_id', 'id'])->on('departments')->restrictOnDelete();
            $table->foreign(['company_id', 'position_id'], 'memberships_position_fk')
                ->references(['company_id', 'id'])->on('positions')->restrictOnDelete();
        });

        DB::statement("ALTER TABLE company_memberships ADD CONSTRAINT company_memberships_employment_check CHECK (employment_status IS NULL OR employment_status IN ('PERMANENT', 'CONTRACT', 'PROBATION', 'INTERNSHIP', 'EXTERNAL'))");
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE company_memberships DROP CONSTRAINT company_memberships_employment_check');

        Schema::table('company_memberships', function (Blueprint $table) {
            $table->dropForeign('memberships_department_fk');
            $table->dropForeign('memberships_position_fk');
        });
        Schema::table('company_memberships', function (Blueprint $table) {
            $table->dropIndex('memberships_department_fk');
            $table->dropIndex('memberships_position_fk');
            $table->dropColumn(['department_id', 'position_id', 'employment_status', 'hired_on']);
        });
    }
};
