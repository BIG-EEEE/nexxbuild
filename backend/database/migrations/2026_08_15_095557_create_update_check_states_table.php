<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Self-creating singleton, same convention as LicenseState /
        // InstallationState -- caches the last real update-check result
        // so the admin UI can render it without hitting the network on
        // every page load.
        Schema::create('update_check_states', function (Blueprint $table) {
            $table->id();
            $table->string('latest_available_version')->nullable();
            $table->boolean('update_available')->default(false);
            $table->text('changelog')->nullable();
            $table->timestamp('last_checked_at')->nullable();
            $table->string('last_check_outcome')->nullable(); // checked|unreachable|failed
            $table->text('last_error_message')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('update_check_states');
    }
};
