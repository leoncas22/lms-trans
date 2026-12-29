<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->char('public_id', 26)->nullable()->after('id');
            $table->string('status', 30)->default('ACTIVE')->after('password');
            $table->string('locale', 5)->nullable()->after('status');
            $table->foreignId('last_company_id')->nullable()->after('locale')->constrained('companies')->nullOnDelete();
            $table->dateTime('last_login_at')->nullable()->after('last_company_id');
            $table->text('two_factor_secret')->nullable()->after('last_login_at');
            $table->text('two_factor_recovery_codes')->nullable()->after('two_factor_secret');
            $table->dateTime('two_factor_confirmed_at')->nullable()->after('two_factor_recovery_codes');
        });

        DB::table('users')->whereNull('public_id')->orderBy('id')->eachById(
            fn (object $user) => DB::table('users')->where('id', $user->id)->update(['public_id' => Str::lower((string) Str::ulid())]),
        );

        Schema::table('users', function (Blueprint $table) {
            $table->char('public_id', 26)->nullable(false)->unique()->change();
        });

        DB::statement("ALTER TABLE users ADD CONSTRAINT users_status_check CHECK (status IN ('ACTIVE', 'LOCKED'))");
        DB::statement("ALTER TABLE users ADD CONSTRAINT users_locale_check CHECK (locale IS NULL OR locale IN ('id', 'en'))");
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE users DROP CONSTRAINT users_status_check');
        DB::statement('ALTER TABLE users DROP CONSTRAINT users_locale_check');

        Schema::table('users', function (Blueprint $table) {
            $table->dropForeign(['last_company_id']);
            $table->dropUnique(['public_id']);
            $table->dropColumn([
                'public_id', 'status', 'locale', 'last_company_id', 'last_login_at',
                'two_factor_secret', 'two_factor_recovery_codes', 'two_factor_confirmed_at',
            ]);
        });
    }
};
