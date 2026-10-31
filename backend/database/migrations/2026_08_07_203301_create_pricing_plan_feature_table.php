<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pricing_plan_feature', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pricing_plan_id')->constrained()->cascadeOnDelete();
            $table->foreignId('pricing_feature_id')->constrained()->cascadeOnDelete();
            $table->boolean('is_included')->default(true);
            // e.g. "50 GB" / "Unlimited" instead of a plain check — matches
            // the Worksuite reference's non-boolean comparison rows.
            $table->string('value_override')->nullable();
            $table->unsignedInteger('order')->default(0);
            $table->timestamps();

            $table->unique(['pricing_plan_id', 'pricing_feature_id'], 'plan_feature_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pricing_plan_feature');
    }
};
