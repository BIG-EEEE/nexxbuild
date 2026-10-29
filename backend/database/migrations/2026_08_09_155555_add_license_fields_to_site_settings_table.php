<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('site_settings', function (Blueprint $table) {
            // Local record-keeping only — no remote verification server
            // and no DRM (M14 follow-up, explicit constraint). The admin
            // types in whatever the purchase/license record says; nothing
            // here calls out anywhere to check it.
            $table->string('license_key')->nullable();
            $table->string('licensed_to')->nullable();
            $table->timestamp('license_recorded_at')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('site_settings', function (Blueprint $table) {
            $table->dropColumn(['license_key', 'licensed_to', 'license_recorded_at']);
        });
    }
};
