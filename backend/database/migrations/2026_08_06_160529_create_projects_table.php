<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * One `projects` row is both an internal engagement and (optionally) a
     * public case study — PM fields always present, portfolio fields only
     * meaningful once `is_public` + `published_at` are set (M0 §E/§I). M4
     * only builds the portfolio-facing half of this table; PM-only features
     * (budget/internal_notes/team assignment workflows) are columns held in
     * reserve for a later milestone, not wired to any UI yet.
     */
    public function up(): void
    {
        Schema::create('projects', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique();
            $table->string('name');
            $table->foreignId('client_id')->nullable()->constrained()->nullOnDelete();

            $table->enum('status', ['planning', 'active', 'on_hold', 'completed', 'archived'])
                ->default('planning');
            $table->date('start_date')->nullable();
            $table->date('end_date')->nullable();
            $table->unsignedInteger('budget')->nullable();
            $table->text('internal_notes')->nullable();

            // Portfolio/case-study fields — nullable because a pure internal
            // engagement never fills them.
            $table->boolean('is_public')->default(false);
            $table->string('summary')->nullable();
            $table->text('overview')->nullable();
            $table->text('challenge')->nullable();
            $table->text('strategy')->nullable();
            $table->text('results')->nullable();
            // Plain public-disk path, matching services.featured_image — no
            // media table/spatie-medialibrary installed (M3 precedent).
            $table->string('featured_image')->nullable();
            $table->boolean('is_featured')->default(false);
            $table->timestamp('published_at')->nullable();
            $table->unsignedInteger('order')->default(0);

            $table->timestamps();

            $table->index(['is_public', 'published_at']);
            $table->index('status');
            $table->index('order');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('projects');
    }
};
