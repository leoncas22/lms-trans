<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('company_memberships', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->restrictOnDelete();
            $table->char('public_id', 26)->unique();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->string('status', 30)->default('ACTIVE');
            $table->string('display_name')->nullable();
            $table->string('employee_number', 50)->nullable();
            $table->dateTime('joined_at');
            $table->dateTime('expires_at')->nullable();
            $table->dateTime('suspended_at')->nullable();
            $table->dateTime('ended_at')->nullable();
            $table->timestamps();

            $table->unique(['company_id', 'user_id']);
            $table->unique(['company_id', 'id']);
            $table->unique(['company_id', 'employee_number']);
            $table->index(['user_id', 'status']);
            $table->index(['company_id', 'status']);
        });

        DB::statement("ALTER TABLE company_memberships ADD CONSTRAINT company_memberships_status_check CHECK (status IN ('ACTIVE', 'SUSPENDED', 'ENDED'))");

        Schema::create('company_membership_roles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->restrictOnDelete();
            $table->foreignId('company_membership_id');
            $table->string('role', 30);
            $table->foreignId('granted_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamps();

            $table->unique(['company_membership_id', 'role']);
            $table->index(['company_id', 'role']);
            $table->foreign(['company_id', 'company_membership_id'], 'membership_roles_membership_fk')
                ->references(['company_id', 'id'])->on('company_memberships')->restrictOnDelete();
        });

        DB::statement("ALTER TABLE company_membership_roles ADD CONSTRAINT company_membership_roles_role_check CHECK (role IN ('COMPANY_ADMIN', 'TRAINER', 'EMPLOYEE'))");
    }

    public function down(): void
    {
        Schema::dropIfExists('company_membership_roles');
        Schema::dropIfExists('company_memberships');
    }
};
