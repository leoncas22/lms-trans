<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('companies', function (Blueprint $table) {
            $table->string('email', 254)->nullable()->after('locale');
            $table->string('phone', 30)->nullable()->after('email');
            $table->string('address', 500)->nullable()->after('phone');
            $table->string('logo_path')->nullable()->after('address');
            $table->dateTime('archived_at')->nullable()->after('suspended_at');

            $table->index(['status', 'name']);
        });

        DB::statement('ALTER TABLE companies DROP CONSTRAINT companies_status_check');
        DB::statement("ALTER TABLE companies ADD CONSTRAINT companies_status_check CHECK (status IN ('ACTIVE', 'SUSPENDED', 'ARCHIVED'))");
    }

    public function down(): void
    {
        // The older application does not know archived companies. Suspended is the closest state without access.
        DB::table('companies')->where('status', 'ARCHIVED')->update(['status' => 'SUSPENDED']);
        DB::statement('ALTER TABLE companies DROP CONSTRAINT companies_status_check');
        DB::statement("ALTER TABLE companies ADD CONSTRAINT companies_status_check CHECK (status IN ('ACTIVE', 'SUSPENDED'))");

        Schema::table('companies', function (Blueprint $table) {
            $table->dropIndex(['status', 'name']);
            $table->dropColumn(['email', 'phone', 'address', 'logo_path', 'archived_at']);
        });
    }
};
