<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * A singleton, same pattern as site_settings — typed columns per
     * section (Hero/Work/Trust/Testimonials/FAQ/CTA) rather than a JSON
     * blob, matching the M6 brief's "structured CMS, not a page builder"
     * constraint. *_ids columns hold an explicit, ordered selection; null
     * means "auto" (existing M4/M5 behavior — most recent / featured).
     */
    public function up(): void
    {
        Schema::create('homepage_settings', function (Blueprint $table) {
            $table->id();

            $table->boolean('hero_visible')->default(true);
            $table->string('hero_eyebrow')->nullable();
            $table->string('hero_headline_line_1')->nullable();
            $table->string('hero_headline_line_2')->nullable();
            $table->text('hero_supporting_copy')->nullable();
            $table->string('hero_primary_cta_label')->nullable();
            $table->string('hero_primary_cta_href')->nullable();
            $table->string('hero_secondary_cta_label')->nullable();
            $table->string('hero_secondary_cta_href')->nullable();
            $table->string('hero_recent_work_note')->nullable();

            $table->boolean('work_visible')->default(true);
            $table->string('work_heading')->nullable();
            $table->string('work_description')->nullable();
            $table->unsignedInteger('work_count')->default(3);
            $table->json('work_project_ids')->nullable();

            $table->boolean('trust_visible')->default(true);
            $table->string('trust_heading')->nullable();
            $table->string('trust_description')->nullable();

            $table->boolean('capabilities_visible')->default(true);
            $table->boolean('process_visible')->default(true);
            $table->boolean('whykmd_visible')->default(true);
            $table->boolean('techwall_visible')->default(true);
            $table->boolean('products_visible')->default(true);

            $table->boolean('testimonials_visible')->default(true);
            $table->string('testimonials_heading')->nullable();
            $table->json('testimonial_ids')->nullable();

            $table->boolean('faq_visible')->default(true);
            $table->string('faq_heading')->nullable();
            $table->json('faq_ids')->nullable();

            $table->boolean('cta_visible')->default(true);
            $table->string('cta_heading')->nullable();
            $table->text('cta_copy')->nullable();
            $table->string('cta_button_label')->nullable();
            $table->string('cta_button_href')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('homepage_settings');
    }
};
