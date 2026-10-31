<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A lightweight pipeline status (M9 §8) alongside the existing
 * `handled_at`/`converted_client_id` bookkeeping — not a replacement.
 * `handled_at` still marks "someone looked at this," `status` tracks where
 * it sits in the inquiry→client journey.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('contact_submissions', function (Blueprint $table) {
            $table->string('status', 20)->default('new')->after('handled_at');
        });
    }

    public function down(): void
    {
        Schema::table('contact_submissions', function (Blueprint $table) {
            $table->dropColumn('status');
        });
    }
};
