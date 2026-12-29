<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('departments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->restrictOnDelete();
            $table->char('public_id', 26)->unique();
            $table->string('code', 20);
            $table->string('name');
            $table->text('description')->nullable();
            $table->string('status', 30)->default('ACTIVE');
            $table->dateTime('archived_at')->nullable();
            $table->timestamps();

            $table->unique(['company_id', 'id']);
            $table->unique(['company_id', 'code']);
            $table->unique(['company_id', 'name']);
            $table->index(['company_id', 'status']);
        });

        Schema::create('positions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->restrictOnDelete();
            $table->char('public_id', 26)->unique();
            $table->foreignId('department_id')->nullable();
            $table->string('code', 20);
            $table->string('name');
            $table->text('description')->nullable();
            $table->string('status', 30)->default('ACTIVE');
            $table->dateTime('archived_at')->nullable();
            $table->timestamps();

            $table->unique(['company_id', 'id']);
            $table->unique(['company_id', 'code']);
            $table->index(['company_id', 'status']);
            $table->foreign(['company_id', 'department_id'], 'positions_department_fk')
                ->references(['company_id', 'id'])->on('departments')->restrictOnDelete();
        });

        foreach (['departments', 'positions'] as $table) {
            DB::statement("ALTER TABLE {$table} ADD CONSTRAINT {$table}_status_check CHECK (status IN ('ACTIVE', 'ARCHIVED'))");
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('positions');
        Schema::dropIfExists('departments');
    }
};
