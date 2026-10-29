<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * M5 §13/14 — a portfolio project (as opposed to a KMD-owned product)
     * needs a "where can I see it" link and, since not every listed project
     * is a client engagement KMD owns outright, a way to say what KMD's
     * actual role was without implying ownership it doesn't have.
     */
    public function up(): void
    {
        Schema::table('projects', function (Blueprint $table) {
            $table->string('external_url')->nullable()->after('featured_image');
            $table->string('role')->nullable()->after('external_url');
        });
    }

    public function down(): void
    {
        Schema::table('projects', function (Blueprint $table) {
            $table->dropColumn(['external_url', 'role']);
        });
    }
};
