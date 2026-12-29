<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('break_glass_grants', function (Blueprint $table) {
            $table->id();
            $table->char('public_id', 26)->unique();
            $table->foreignId('company_id')->constrained()->restrictOnDelete();
            $table->foreignId('requested_by')->constrained('users')->restrictOnDelete();
            $table->string('reason_category', 30);
            $table->text('reason');
            $table->string('reference')->nullable();
            $table->json('scopes');
            $table->string('access_level', 30)->default('READ_ONLY');
            $table->unsignedSmallInteger('duration_minutes');
            $table->boolean('is_emergency')->default(false);
            $table->dateTime('requested_at');
            $table->foreignId('decided_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->dateTime('decided_at')->nullable();
            $table->string('decision', 30)->nullable();
            $table->dateTime('started_at')->nullable();
            $table->dateTime('expires_at')->nullable();
            $table->dateTime('ended_at')->nullable();
            $table->foreignId('ended_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->string('end_reason', 30)->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->dateTime('reviewed_at')->nullable();
            $table->text('review_note')->nullable();
            $table->timestamps();

            $table->index(['company_id', 'requested_at']);
            $table->index(['requested_by', 'expires_at']);
            $table->index(['ended_at', 'expires_at']);
        });

        foreach ([
            'level' => "access_level = 'READ_ONLY'",
            'duration' => 'duration_minutes BETWEEN 1 AND 60 AND (is_emergency = 0 OR duration_minutes <= 30)',
            'window' => 'started_at IS NULL OR (expires_at IS NOT NULL AND expires_at <= started_at + INTERVAL duration_minutes MINUTE)',
            'approval' => "started_at IS NULL OR is_emergency = 1 OR (decision IS NOT NULL AND decision = 'APPROVED')",
            'decider' => 'decided_by IS NULL OR decided_by <> requested_by',
            'reviewer' => 'reviewed_by IS NULL OR reviewed_by <> requested_by',
        ] as $name => $rule) {
            DB::statement("ALTER TABLE break_glass_grants ADD CONSTRAINT break_glass_grants_{$name}_check CHECK ({$rule})");
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('break_glass_grants');
    }
};
