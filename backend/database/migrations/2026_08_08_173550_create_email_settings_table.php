<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A singleton row (M12 §6), same self-creating `::current()` convention
 * as SiteSetting/PricingSetting — Super Admin configures outgoing mail
 * without touching `.env`. `password` uses Eloquent's `encrypted` cast
 * (AES-256 via APP_KEY), same protection PaymentSetting's secret_key
 * already gets. Until `enabled` is true, the app keeps using whatever
 * `.env`/config/mail.php already has — this table only overrides the
 * mailer when a Super Admin has genuinely configured and turned it on.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('email_settings', function (Blueprint $table) {
            $table->id();
            $table->string('driver', 20)->default('smtp');
            $table->string('host')->nullable();
            $table->unsignedInteger('port')->nullable();
            $table->string('username')->nullable();
            $table->text('password')->nullable();
            $table->string('encryption', 10)->nullable();
            $table->string('from_address')->nullable();
            $table->string('from_name')->nullable();
            $table->string('reply_to')->nullable();
            $table->boolean('enabled')->default(false);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('email_settings');
    }
};
