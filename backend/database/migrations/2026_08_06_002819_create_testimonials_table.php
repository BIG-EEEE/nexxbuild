<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('testimonials', function (Blueprint $table) {
            $table->id();
            $table->string('author');
            $table->string('role')->nullable();
            $table->string('company')->nullable();
            $table->string('avatar')->nullable();
            $table->text('quote');
            $table->unsignedTinyInteger('rating')->nullable();
            $table->boolean('is_featured')->default(false);
            $table->enum('status', ['draft', 'published'])->default('draft');
            // Polymorphic per M0 §E ("attachable to projects/products/pages"),
            // nullable so a testimonial can also stand alone (e.g. a general
            // studio quote not tied to one project/service). Explicit short
            // index name: Laravel's auto-generated name for this column pair
            // ("testimonials_testimonial_subject_type_testimonial_subject_id_index",
            // 68 chars) exceeds MySQL's 64-char identifier limit — a real
            // failure (SQLSTATE 42000 / error 1059) hit on a fresh MySQL
            // install, never caught locally because tests run on SQLite,
            // which has no such limit.
            $table->nullableMorphs('testimonial_subject', 'testimonials_subject_index');
            $table->timestamps();

            $table->index('status');
            $table->index('is_featured');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('testimonials');
    }
};
