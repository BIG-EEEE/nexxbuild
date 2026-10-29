<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Super-Admin overrides for values that were previously env-only
 * (config/updates.php, config/licensing.php, config/media.php) — flagged
 * by a configuration audit as a genuine gap, since every comparable
 * operational value in this app (SMTP, SMS, payment credentials) is
 * already Super-Admin-configurable. Every column is nullable and means
 * "use the .env/config default" when null — an install that never touches
 * this settings screen behaves exactly as it did before this table existed.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('platform_operations_settings', function (Blueprint $table) {
            $table->id();
            $table->unsignedSmallInteger('update_check_interval_hours')->nullable();
            $table->unsignedSmallInteger('license_validation_interval_hours')->nullable();
            $table->unsignedInteger('media_max_upload_kb')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('platform_operations_settings');
    }
};
