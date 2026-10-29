<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Deliberately separate from the M6 `media` table (M8 §16). Media is a flat,
 * admin-only site-asset library with no polymorphic ownership or visibility
 * flags — bolting client access control onto it would risk that control
 * leaking into the general asset picker. Project files get their own table
 * with real ownership/visibility, stored on the `local` (private) disk and
 * served only through an authorized, policy-checked download route — never
 * a public URL.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('project_files', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained()->cascadeOnDelete();
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('disk', 20)->default('local');
            $table->string('path');
            $table->string('original_filename');
            $table->string('mime_type');
            $table->unsignedBigInteger('size');
            $table->string('category', 20)->default('other');
            $table->boolean('client_visible')->default(true);
            $table->timestamps();

            $table->index(['project_id', 'category']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('project_files');
    }
};
