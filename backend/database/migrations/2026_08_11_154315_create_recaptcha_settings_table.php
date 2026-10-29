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
        Schema::create('recaptcha_settings', function (Blueprint $table) {
            $table->id();
            $table->boolean('enabled')->default(false);
            // 'v2' (checkbox challenge) or 'v3' (invisible, score-based).
            $table->string('mode')->default('v3');
            $table->string('site_key')->nullable();
            $table->text('secret_key')->nullable();
            // Only meaningful for v3 — Google returns a 0.0-1.0 score per
            // verification; anything below this is treated as a bot.
            $table->decimal('score_threshold', 2, 1)->default(0.5);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('recaptcha_settings');
    }
};
