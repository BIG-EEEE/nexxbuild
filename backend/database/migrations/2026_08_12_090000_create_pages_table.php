<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The M17 Page CMS — deliberately mirrors `posts` exactly (status is
     * draft/published only, "scheduled" is computed from published_at in
     * the future, same as Post/Project) rather than inventing a second
     * content-modeling convention. `content` is the same JSON block array
     * shape as `posts.content`, validated by the same BlockSanitizer/
     * BlockTypes vocabulary — one block system, not two.
     */
    public function up(): void
    {
        Schema::create('pages', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('slug')->unique();
            $table->string('excerpt', 300)->nullable();
            $table->longText('content');
            $table->string('template')->default('blank');
            $table->foreignId('author_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('featured_image')->nullable();
            $table->string('featured_image_alt')->nullable();
            $table->string('status')->default('draft');
            $table->timestamp('published_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'published_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pages');
    }
};
