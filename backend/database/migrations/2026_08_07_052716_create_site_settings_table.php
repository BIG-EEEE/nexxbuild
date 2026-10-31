<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * A single-row table, not a key-value store — the fixed, known set of
     * brand/contact/SEO fields the M6 brief specifies stays typed and
     * PHPStan-checkable rather than an arbitrary settings blob (M6 §1: the
     * design system stays controlled even as content becomes configurable).
     */
    public function up(): void
    {
        Schema::create('site_settings', function (Blueprint $table) {
            $table->id();

            $table->string('brand_name')->default('Kwesi Moore Digital');
            $table->string('short_name')->default('KMD');
            $table->string('logo_path')->nullable();
            $table->string('dark_logo_path')->nullable();
            $table->string('favicon_path')->nullable();
            $table->string('accent_color')->default('#ffa600');
            $table->string('default_theme')->default('dark');
            $table->boolean('allow_theme_toggle')->default(true);

            $table->text('footer_text')->nullable();
            $table->string('footer_copyright')->nullable();

            $table->string('contact_email')->nullable();
            $table->string('contact_phone')->nullable();
            $table->string('contact_whatsapp')->nullable();
            $table->string('contact_location')->nullable();
            $table->string('contact_availability_text')->nullable();

            $table->string('seo_default_title')->nullable();
            $table->text('seo_default_description')->nullable();
            $table->string('seo_default_og_image')->nullable();
            $table->string('seo_robots_default')->default('index,follow');

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('site_settings');
    }
};
