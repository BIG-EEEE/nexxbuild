<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A singleton row, same self-creating `::current()` convention as
 * SiteSetting/PricingSetting (M11 §17) — Super Admin configures the
 * provider without touching code or `.env`. `secret_key`/`webhook_secret`
 * use Eloquent's `encrypted` cast (AES-256 via APP_KEY) rather than plain
 * text — the same class of protection env vars get from not being in
 * source control, without inventing a new secrets system.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payment_settings', function (Blueprint $table) {
            $table->id();
            $table->string('provider', 20)->default('paystack');
            $table->boolean('enabled')->default(false);
            $table->boolean('test_mode')->default(true);
            $table->string('public_key')->nullable();
            $table->text('secret_key')->nullable();
            $table->string('currency', 3)->default('GHS');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payment_settings');
    }
};
