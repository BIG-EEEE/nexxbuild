<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // M14 added these as a deliberate local-only placeholder ("no
        // remote verification, no DRM" — see that migration's own
        // comment). M15 supersedes them with license_states, a dedicated
        // table matching every other integration in this codebase
        // (EmailSetting, PaymentSetting, InstallationState) rather than
        // cramming a dozen license-lifecycle columns onto a branding
        // table. Safe to drop outright: M14 is still uncommitted and
        // nothing else in the codebase reads these columns.
        Schema::table('site_settings', function (Blueprint $table) {
            $table->dropColumn(['license_key', 'licensed_to', 'license_recorded_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('site_settings', function (Blueprint $table) {
            $table->string('license_key')->nullable();
            $table->string('licensed_to')->nullable();
            $table->timestamp('license_recorded_at')->nullable();
        });
    }
};
