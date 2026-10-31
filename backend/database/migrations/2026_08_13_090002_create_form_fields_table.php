<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * `name` is the machine key a submission's JSON data is keyed by —
     * unique per form so FormSubmissionValidator can build rules keyed
     * off it without collisions. `options`/`validation`/`conditional`
     * are small structured JSON, validated by FormFieldSanitizer the same
     * way BlockSanitizer validates block data — never trusted raw.
     */
    public function up(): void
    {
        Schema::create('form_fields', function (Blueprint $table) {
            $table->id();
            $table->foreignId('form_id')->constrained()->cascadeOnDelete();
            $table->foreignId('form_step_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('type');
            $table->string('name');
            $table->string('label');
            $table->string('placeholder')->nullable();
            $table->string('help_text', 300)->nullable();
            $table->json('options')->nullable();
            $table->json('validation')->nullable();
            $table->json('conditional_logic')->nullable();
            $table->string('width')->default('full');
            $table->unsignedSmallInteger('order')->default(0);
            $table->timestamps();

            $table->unique(['form_id', 'name']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('form_fields');
    }
};
