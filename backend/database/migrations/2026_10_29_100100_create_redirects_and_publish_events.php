<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Slug changes on a published record create a permanent redirect here. The public API serves
        // the list; the frontend (or Nginx) applies it. Validation lives in App\Models\Redirect.
        Schema::create('redirects', function (Blueprint $table) {
            $table->id();
            $table->string('from_path')->unique();   // e.g. /services/old-slug
            $table->string('to_path');               // internal path only, never an external URL
            $table->unsignedSmallInteger('status_code')->default(301);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        // One row per attempt to tell the frontend that content changed, so a failed hook is visible
        // to administrators instead of silently leaving a stale site.
        Schema::create('publish_events', function (Blueprint $table) {
            $table->id();
            $table->json('tags');                    // frontend cache tags, e.g. ["services","sitemap"]
            $table->string('subject_type')->nullable();
            $table->string('subject_slug')->nullable();
            $table->string('action', 24);            // saved | deleted
            $table->string('status', 16);            // sent | failed | skipped
            $table->unsignedSmallInteger('http_status')->nullable();
            $table->string('error', 255)->nullable();
            $table->unsignedTinyInteger('attempts')->default(0);
            $table->timestamps();

            $table->index(['status', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('publish_events');
        Schema::dropIfExists('redirects');
    }
};
