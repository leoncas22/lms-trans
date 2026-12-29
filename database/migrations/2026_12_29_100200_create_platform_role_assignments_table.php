<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('platform_role_assignments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->string('role', 30);
            $table->foreignId('granted_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->dateTime('revoked_at')->nullable();
            $table->timestamps();

            $table->unique(['user_id', 'role']);
        });

        DB::statement("ALTER TABLE platform_role_assignments ADD CONSTRAINT platform_role_assignments_role_check CHECK (role = 'SUPER_ADMIN')");
    }

    public function down(): void
    {
        Schema::dropIfExists('platform_role_assignments');
    }
};
