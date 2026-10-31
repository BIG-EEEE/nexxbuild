<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Immutable audit log for the client approval flow (M8 §12) — who acted,
 * when, what. The milestone's own `status` is the current-state source of
 * truth; this table is the append-only history behind it.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('milestone_approvals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_milestone_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('action', 20);
            $table->text('comment')->nullable();
            $table->timestamps();

            $table->index('project_milestone_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('milestone_approvals');
    }
};
