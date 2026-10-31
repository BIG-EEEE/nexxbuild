<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Milestones double as the project's "phases" (M8 §9/§11) — an ordered
 * milestone list already gives a simple project journey and meaningful
 * progress ("3 of 6 complete"), so a separate ProjectPhase table would just
 * duplicate the same ordering/status concept. One system, not two.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('project_milestones', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained()->cascadeOnDelete();
            $table->string('title');
            $table->text('description')->nullable();
            $table->string('status', 20)->default('upcoming');
            $table->unsignedInteger('order')->default(0);
            $table->date('due_date')->nullable();
            $table->date('completed_date')->nullable();
            $table->boolean('client_visible')->default(true);
            $table->boolean('requires_client_approval')->default(false);
            $table->timestamps();

            $table->index(['project_id', 'order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('project_milestones');
    }
};
