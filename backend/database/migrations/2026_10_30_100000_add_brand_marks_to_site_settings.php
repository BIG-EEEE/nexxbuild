<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The website shows two pictures of the brand: the full logo and the small mark (used on narrow
 * screens). Each has a version for light pages and one for dark pages, so the mark needs two fields
 * next to the existing logo, dark logo and favicon.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('site_settings', function (Blueprint $table) {
            $table->string('mark_path')->nullable()->after('dark_logo_path');
            $table->string('dark_mark_path')->nullable()->after('mark_path');
        });
    }

    public function down(): void
    {
        Schema::table('site_settings', function (Blueprint $table) {
            $table->dropColumn(['mark_path', 'dark_mark_path']);
        });
    }
};
