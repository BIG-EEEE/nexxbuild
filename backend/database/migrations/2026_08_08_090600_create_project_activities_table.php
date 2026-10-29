<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Controlled activity/event log (M8 §15) — `type` is constrained to
 * App\Models\ProjectActivity::TYPES at write time (same allow-list pattern
 * as ProjectSection::TYPES from M4), never freeform. `description` is
 * precomputed human-readable text at write time, not reconstructed from
 * `type` in the frontend. `subject` is an optional polymorphic pointer to
 * whatever triggered the event (a milestone, request, file, message).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('project_activities', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained()->cascadeOnDelete();
            $table->foreignId('causer_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('type', 40);
            $table->string('description');
            $table->nullableMorphs('subject');
            $table->json('metadata')->nullable();
            $table->timestamps();

            $table->index(['project_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('project_activities');
    }
};
