<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A message is always project-level; `project_request_id` is set when it's
 * part of a specific request's thread and left null for general project
 * chat (M8 §14).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('project_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained()->cascadeOnDelete();
            $table->foreignId('project_request_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('author_id')->nullable()->constrained('users')->nullOnDelete();
            $table->text('body');
            $table->timestamps();

            $table->index(['project_id', 'created_at']);
            $table->index('project_request_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('project_messages');
    }
};
