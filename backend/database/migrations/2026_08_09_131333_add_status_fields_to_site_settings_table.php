<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Status-page/docs configuration extends the existing single-row
     * SiteSetting (M14) rather than a new SystemSetting/StatusSettings
     * table — it's the same kind of platform-identity config (brand name,
     * contact, SEO defaults) already living there.
     */
    public function up(): void
    {
        Schema::table('site_settings', function (Blueprint $table) {
            $table->boolean('status_page_enabled')->default(true)->after('seo_robots_default');
            $table->string('docs_url')->nullable()->after('status_page_enabled');
            $table->string('status_support_title')->nullable()->after('docs_url');
            $table->string('status_support_description')->nullable()->after('status_support_title');
            $table->string('status_support_link')->nullable()->after('status_support_description');
        });
    }

    public function down(): void
    {
        Schema::table('site_settings', function (Blueprint $table) {
            $table->dropColumn([
                'status_page_enabled', 'docs_url',
                'status_support_title', 'status_support_description', 'status_support_link',
            ]);
        });
    }
};
