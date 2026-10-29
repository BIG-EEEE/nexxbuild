<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * A single row, the same self-creating-singleton convention as
     * SiteSetting — but deliberately its own table, not a SiteSetting
     * column: install-state has to be queryable (and query-safe to fail)
     * before we can assume anything else about the schema exists yet.
     */
    public function up(): void
    {
        Schema::create('installation_states', function (Blueprint $table) {
            $table->id();
            $table->timestamp('installed_at')->nullable();
            $table->foreignId('installed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('app_version', 40)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('installation_states');
    }
};
