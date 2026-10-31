<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Per-user "last visited this project's activity" marker — lighter than a
 * read-receipt row per message (M8 §14's "if practical"). Unread = any
 * message/activity newer than this timestamp.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('project_reads', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->timestamp('last_read_at')->nullable();

            $table->unique(['project_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('project_reads');
    }
};
