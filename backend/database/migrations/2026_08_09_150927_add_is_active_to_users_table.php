<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The real gap this closes: there was no way to offboard a departed
     * staff member — no delete route exists (it would break historical
     * `created_by`/`causer_id` references throughout the app), and
     * nothing blocked their login. A soft "is_active" switch is the
     * standard, non-destructive way to revoke access without losing
     * attribution on their past work.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('is_active')->default(true)->after('client_id');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('is_active');
        });
    }
};
