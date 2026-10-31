<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('navigation_items', function (Blueprint $table) {
            $table->id();
            $table->string('label');
            $table->string('href');
            // 'primary' = header nav, 'footer' = footer link column — one
            // manager for both (M6 §8) rather than two parallel systems.
            $table->string('group')->default('primary');
            $table->boolean('is_active')->default(true);
            $table->boolean('is_external')->default(false);
            $table->boolean('open_in_new_tab')->default(false);
            $table->unsignedInteger('order')->default(0);
            $table->timestamps();

            $table->index(['group', 'order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('navigation_items');
    }
};
