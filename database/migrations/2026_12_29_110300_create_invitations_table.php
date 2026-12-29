<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('invitations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->restrictOnDelete();
            $table->char('public_id', 26)->unique();
            $table->string('email', 254);
            $table->string('display_name')->nullable();
            $table->string('employee_number', 50)->nullable();
            $table->foreignId('department_id')->nullable();
            $table->foreignId('position_id')->nullable();
            $table->char('token_hash', 64)->unique();
            $table->unsignedTinyInteger('valid_days')->default(7);
            $table->dateTime('sent_at');
            $table->unsignedSmallInteger('sent_count')->default(1);
            $table->dateTime('expires_at');
            $table->dateTime('accepted_at')->nullable();
            $table->dateTime('revoked_at')->nullable();
            $table->foreignId('invited_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('accepted_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->foreignId('revoked_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamps();

            $table->unique(['company_id', 'id']);
            $table->index(['company_id', 'email']);
            $table->index(['company_id', 'created_at']);
            $table->foreign(['company_id', 'department_id'], 'invitations_department_fk')
                ->references(['company_id', 'id'])->on('departments')->restrictOnDelete();
            $table->foreign(['company_id', 'position_id'], 'invitations_position_fk')
                ->references(['company_id', 'id'])->on('positions')->restrictOnDelete();
        });

        DB::statement('ALTER TABLE invitations ADD CONSTRAINT invitations_validity_check CHECK (valid_days BETWEEN 1 AND 7)');
        DB::statement('ALTER TABLE invitations ADD CONSTRAINT invitations_outcome_check CHECK (accepted_at IS NULL OR revoked_at IS NULL)');

        Schema::create('invitation_roles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->restrictOnDelete();
            $table->foreignId('invitation_id');
            $table->string('role', 30);
            $table->timestamps();

            $table->unique(['invitation_id', 'role']);
            $table->foreign(['company_id', 'invitation_id'], 'invitation_roles_invitation_fk')
                ->references(['company_id', 'id'])->on('invitations')->restrictOnDelete();
        });

        DB::statement("ALTER TABLE invitation_roles ADD CONSTRAINT invitation_roles_role_check CHECK (role IN ('COMPANY_ADMIN', 'TRAINER', 'EMPLOYEE'))");
    }

    public function down(): void
    {
        Schema::dropIfExists('invitation_roles');
        Schema::dropIfExists('invitations');
    }
};
