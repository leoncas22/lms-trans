<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Set by an emergency lock. Until the owner completes a password reset, the account cannot sign in. */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dateTime('password_reset_required_at')->nullable()->after('status');
        });
    }

    /** Without the column the old password would work again, so these accounts are locked first. */
    public function down(): void
    {
        DB::table('users')->whereNotNull('password_reset_required_at')->update(['status' => 'LOCKED']);

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('password_reset_required_at');
        });
    }
};
