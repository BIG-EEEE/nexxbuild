<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The small, closed block system for case-study storytelling (M4 §6).
     * Fixed narrative columns already live on `projects` (overview,
     * challenge, strategy, results — M0 §E) and structural elements
     * (technology wall, next-project nav, CTA) are always rendered by the
     * page itself — this table is only for the parts that genuinely vary
     * per project: visual storytelling and where a testimonial/timeline
     * lands in the story. `type` is a plain string (app-validated against a
     * closed list in the FormRequest, not a DB enum) so adding a new block
     * type later is a one-line change, not a migration.
     */
    public function up(): void
    {
        Schema::create('project_sections', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained()->cascadeOnDelete();
            $table->string('type');
            $table->json('content');
            $table->unsignedInteger('order')->default(0);
            $table->timestamps();

            $table->index(['project_id', 'order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('project_sections');
    }
};
