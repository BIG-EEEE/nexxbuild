<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique();
            $table->string('name');
            $table->string('short_description')->nullable();
            $table->text('description')->nullable();
            $table->foreignId('product_category_id')->nullable()->constrained()->nullOnDelete();
            // Optional link back to an M7 pricing plan — only meaningful
            // when that plan is genuinely a fixed, buyable package rather
            // than a custom-quote engagement (M11 §26).
            $table->foreignId('pricing_plan_id')->nullable()->constrained('pricing_plans')->nullOnDelete();
            $table->string('product_type', 20)->default('digital');
            $table->string('featured_image')->nullable();
            $table->json('gallery')->nullable();
            $table->decimal('price', 10, 2);
            $table->decimal('sale_price', 10, 2)->nullable();
            $table->string('currency', 3)->default('GHS');
            $table->boolean('is_active')->default(true);
            $table->boolean('is_featured')->default(false);
            // A product can be listed/described without being buyable yet
            // (M11 §3/§34) — the real current state of every KMD product.
            $table->boolean('purchase_enabled')->default(false);
            $table->string('availability_note')->nullable();
            $table->unsignedInteger('order')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('products');
    }
};
