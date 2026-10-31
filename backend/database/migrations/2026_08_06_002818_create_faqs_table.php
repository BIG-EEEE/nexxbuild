<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * M0 §N modeled FAQ content as a `page_sections`/`project_sections` JSON
     * block rather than a standalone table. That block system doesn't exist
     * yet (no `page_sections` table has been built by any milestone through
     * M2.1), and M3 explicitly requires a reusable FAQ system with its own
     * admin CRUD, global entries, and per-service entries — none of which a
     * one-off JSON block on a not-yet-built page-builder can deliver. This is
     * a deliberate, documented deviation from the M0 doc, not an oversight.
     */
    public function up(): void
    {
        Schema::create('faqs', function (Blueprint $table) {
            $table->id();
            $table->string('question');
            $table->text('answer');
            // Nullable = global FAQ (shown site-wide / homepage). Non-null = scoped
            // to that model (Service, for now — polymorphic so it generalizes).
            $table->nullableMorphs('faqable');
            $table->enum('status', ['draft', 'published'])->default('draft');
            $table->unsignedInteger('order')->default(0);
            $table->timestamps();

            $table->index('status');
            $table->index('order');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('faqs');
    }
};
