<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Coming Soon / maintenance config on the same single-row SiteSetting
     * (M14) — a public-availability toggle, not a second branding system.
     */
    public function up(): void
    {
        Schema::table('site_settings', function (Blueprint $table) {
            $table->boolean('coming_soon_enabled')->default(false)->after('status_support_link');
            $table->string('coming_soon_headline')->nullable()->after('coming_soon_enabled');
            $table->text('coming_soon_message')->nullable()->after('coming_soon_headline');
            $table->date('coming_soon_launch_at')->nullable()->after('coming_soon_message');
            $table->string('coming_soon_cta_label')->nullable()->after('coming_soon_launch_at');
            $table->string('coming_soon_cta_url')->nullable()->after('coming_soon_cta_label');
        });
    }

    public function down(): void
    {
        Schema::table('site_settings', function (Blueprint $table) {
            $table->dropColumn([
                'coming_soon_enabled', 'coming_soon_headline', 'coming_soon_message',
                'coming_soon_launch_at', 'coming_soon_cta_label', 'coming_soon_cta_url',
            ]);
        });
    }
};
