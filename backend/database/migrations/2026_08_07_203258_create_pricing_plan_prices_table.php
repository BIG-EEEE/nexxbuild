<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Explicit per-currency amounts, not live exchange-rate conversion
     * (M7 §8) — the Super Admin sets what GHS/USD/etc actually display,
     * so pricing never silently drifts with the market.
     */
    public function up(): void
    {
        Schema::create('pricing_plan_prices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pricing_plan_id')->constrained()->cascadeOnDelete();
            $table->string('currency', 3);
            $table->decimal('amount', 12, 2);
            $table->timestamps();

            $table->unique(['pricing_plan_id', 'currency']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pricing_plan_prices');
    }
};
