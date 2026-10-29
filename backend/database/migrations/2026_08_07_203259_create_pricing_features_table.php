<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * A reusable, relational feature list (M7 §5) — not JSON on the plan
     * row. `group` clusters rows in the comparison table (e.g. "Design",
     * "Support") the same way the Worksuite reference groups its compare
     * table with section rows.
     */
    public function up(): void
    {
        Schema::create('pricing_features', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('description')->nullable();
            // Validated lucide-react icon key (see StorePricingFeatureRequest::ICONS)
            $table->string('icon')->nullable();
            $table->string('group')->nullable();
            $table->unsignedInteger('order')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pricing_features');
    }
};
