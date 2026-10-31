<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * One category per post (M13 §2) — a single, simple editorial axis
     * rather than a many-to-many taxonomy the small editorial team would
     * never need. SEO fields live on the polymorphic `seo_meta` table via
     * HasSeo, same as Service/Project, not duplicated here.
     */
    public function up(): void
    {
        Schema::create('post_categories', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->text('description')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('post_categories');
    }
};
