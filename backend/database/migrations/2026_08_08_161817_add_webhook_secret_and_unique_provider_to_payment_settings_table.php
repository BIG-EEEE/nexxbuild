<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Payment settings move from a single global row to one row per provider
 * (M11 follow-up: Paystack for Africa, Stripe for everywhere else) —
 * `enabled` now means "this is the active provider at checkout," so at
 * most one row may have it set; enforced in PaymentSettingController, not
 * the database, since a partial-unique index needs a DB-specific
 * expression this app's SQLite/MySQL split doesn't share.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('payment_settings', function (Blueprint $table) {
            $table->text('webhook_secret')->nullable()->after('secret_key');
            $table->unique('provider');
        });
    }

    public function down(): void
    {
        Schema::table('payment_settings', function (Blueprint $table) {
            $table->dropUnique(['provider']);
            $table->dropColumn('webhook_secret');
        });
    }
};
