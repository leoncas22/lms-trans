<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('companies', function (Blueprint $table) {
            $table->id();
            $table->char('public_id', 26)->unique();
            $table->string('name');
            $table->string('code', 20)->unique();
            $table->string('status', 30)->default('ACTIVE');
            $table->string('timezone', 64)->default('Asia/Jakarta');
            $table->string('locale', 5)->default('id');
            $table->dateTime('suspended_at')->nullable();
            $table->timestamps();
        });

        DB::statement("ALTER TABLE companies ADD CONSTRAINT companies_status_check CHECK (status IN ('ACTIVE', 'SUSPENDED'))");
        DB::statement("ALTER TABLE companies ADD CONSTRAINT companies_locale_check CHECK (locale IN ('id', 'en'))");
    }

    public function down(): void
    {
        Schema::dropIfExists('companies');
    }
};
