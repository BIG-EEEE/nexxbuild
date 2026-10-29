<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pricing_plans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pricing_category_id')->nullable()->constrained()->nullOnDelete();
            // A plan can optionally point at one real portfolio project as
            // proof of what this tier of engagement looks like (M7 §12).
            $table->foreignId('project_id')->nullable()->constrained()->nullOnDelete();

            $table->string('slug')->unique();
            $table->string('name');
            $table->string('eyebrow')->nullable();
            $table->string('short_description')->nullable();
            $table->text('long_description')->nullable();

            // 'fixed' = show the exact price, 'starting_from' = prefix
            // "Starting from", 'custom_quote' = no price at all, CTA only.
            $table->string('price_display_mode')->default('fixed');
            $table->string('billing_label')->nullable();

            $table->string('cta_label')->nullable();
            $table->string('cta_url')->nullable();

            $table->boolean('is_featured')->default(false);
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('order')->default(0);

            $table->string('note')->nullable();
            $table->string('delivery_timeframe')->nullable();
            $table->string('revisions_info')->nullable();
            $table->text('suitability_text')->nullable();
            $table->string('image_path')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pricing_plans');
    }
};
