<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('technologies', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique();
            $table->string('name');
            // simple-icons slug (resources/js/data uses the same package) — nullable, some
            // technologies (e.g. "Automation APIs") have no accurate mark.
            $table->string('icon')->nullable();
            // Groups the studio capability wall (Build/Design/Commerce/Growth) — see M3 §13.
            $table->string('category')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('technologies');
    }
};
