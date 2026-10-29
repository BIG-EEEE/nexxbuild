<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Singleton, same pattern as site_settings/homepage_settings — the
     * /pricing page's editable copy and currency configuration. SEO is
     * handled by the existing polymorphic seo_meta table via HasSeo, not
     * duplicated here (M7 §24).
     */
    public function up(): void
    {
        Schema::create('pricing_settings', function (Blueprint $table) {
            $table->id();

            $table->string('hero_eyebrow')->nullable();
            $table->string('hero_heading')->nullable();
            $table->text('hero_subtext')->nullable();

            $table->string('decision_heading')->nullable();
            $table->text('decision_copy')->nullable();

            $table->string('custom_heading')->nullable();
            $table->text('custom_copy')->nullable();
            $table->string('custom_cta_label')->nullable();
            $table->string('custom_cta_href')->nullable();

            $table->json('faq_ids')->nullable();

            $table->string('default_currency', 3)->default('GHS');
            $table->json('enabled_currencies')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pricing_settings');
    }
};
