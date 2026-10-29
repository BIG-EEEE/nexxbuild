<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('services', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique();
            $table->string('name');
            $table->string('tagline');
            $table->string('short_description');
            $table->text('description');
            // "The problem" hero section on the detail page (M3 §9) — not in the
            // M0 §E field list, added because the detail-page structure the
            // milestone asks for has nowhere else to hold it.
            $table->text('problem')->nullable();
            // Deliverables list ("What is included" — M3 §9). M0 §E doesn't specify
            // a home for this; a JSON string list avoids a separate one-column
            // child table for what is always short, ordered, service-owned copy.
            $table->json('outcomes')->nullable();
            $table->string('icon')->nullable();
            // M0 §E says `featured_image_id` (FK to a polymorphic media table), but
            // spatie/laravel-medialibrary was never installed (verified in the M3
            // architecture audit) and no `media` table exists. A plain public-disk
            // path avoids introducing a whole media subsystem for one column.
            $table->string('featured_image')->nullable();
            $table->enum('status', ['draft', 'published', 'archived'])->default('draft');
            // M0 §B calls out WordPress Development / AI Systems as "flagship,
            // featured services from day one" but §E's literal field list has no
            // flag for it — added to make that product requirement expressible.
            $table->boolean('is_featured')->default(false);
            $table->unsignedInteger('order')->default(0);
            $table->timestamps();

            $table->index('status');
            $table->index('order');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('services');
    }
};
