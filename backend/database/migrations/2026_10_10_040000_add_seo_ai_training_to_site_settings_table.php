<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Whether model-training crawlers (GPTBot, ClaudeBot, Google-Extended...)
 * may read the public site. Answer engines that cite the site are governed
 * by the site-wide robots default instead. On by default: the studio wants
 * AI models to describe it accurately.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('site_settings', function (Blueprint $table) {
            $table->boolean('seo_ai_training')->default(true)->after('seo_robots_default');
        });
    }

    public function down(): void
    {
        Schema::table('site_settings', function (Blueprint $table) {
            $table->dropColumn('seo_ai_training');
        });
    }
};
