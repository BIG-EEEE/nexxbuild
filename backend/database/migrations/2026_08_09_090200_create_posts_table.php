<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * `status` is deliberately just draft/published (M13 §1) — "scheduled"
     * is not a third persisted value but a computed state (published +
     * `published_at` still in the future), exactly the same pattern
     * `projects.is_public` + `published_at` already established. This
     * avoids a status column that can drift out of sync with its own date
     * (e.g. status=scheduled after the date has already passed).
     *
     * `content` stores author-authored Markdown, never raw HTML — rendered
     * through CommonMark with HTML input stripped at render time (see
     * MarkdownRenderer), so there is no arbitrary-HTML injection surface
     * even though the column itself has no sanitization at rest.
     *
     * `featured_image` mirrors the plain public-disk-path convention
     * already used by `services.featured_image` / `projects.featured_image`
     * — populated via the existing MediaPicker, not a new upload system.
     */
    public function up(): void
    {
        Schema::create('posts', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('slug')->unique();
            $table->string('excerpt', 300)->nullable();
            $table->longText('content');
            $table->foreignId('post_category_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('author_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('featured_image')->nullable();
            $table->string('featured_image_alt')->nullable();
            $table->string('status')->default('draft');
            $table->timestamp('published_at')->nullable();
            $table->boolean('is_featured')->default(false);
            $table->unsignedSmallInteger('reading_time')->default(1);
            $table->timestamps();

            $table->index(['status', 'published_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('posts');
    }
};
