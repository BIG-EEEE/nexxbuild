<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Widens `status` from a fixed 5-value DB enum to a plain string, so the
 * client-facing lifecycle (M8 §8) can add values (inquiry, review,
 * client_approval, cancelled) without a destructive column rebuild. The
 * existing 5 values are untouched — this is additive, not a replacement
 * status system. Validation of the allowed set moves to App\Enums\ProjectStatus.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('projects', function (Blueprint $table) {
            $table->string('status', 30)->default('planning')->change();
        });
    }

    public function down(): void
    {
        Schema::table('projects', function (Blueprint $table) {
            $table->enum('status', ['planning', 'active', 'on_hold', 'completed', 'archived'])
                ->default('planning')
                ->change();
        });
    }
};
