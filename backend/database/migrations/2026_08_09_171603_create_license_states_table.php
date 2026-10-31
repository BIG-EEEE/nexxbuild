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
        Schema::create('license_states', function (Blueprint $table) {
            $table->id();

            // Generated once, on first access — stable across re-activation,
            // domain changes, and license-key swaps. Not derived from the
            // domain alone (M15 §Phase 4), so KMD-Platform can tell "the
            // same install re-activated" apart from "a different install
            // happens to share a domain."
            $table->uuid('installation_id')->unique();

            // What the Super Admin entered. Cleared on deactivation/removal.
            $table->string('license_key')->nullable();

            // The domain KMD-Platform actually has an active LicenseActivation
            // record for — normalized the same way LicenseActivation::normalizeDomain()
            // does on their side, so the two stay comparable.
            $table->string('domain')->nullable();

            // Cached copy of the last real response from KMD-Platform's
            // /licenses/validate (or /activate). Never fabricated locally —
            // every one of these is either a real value from the API or null.
            $table->string('status')->nullable();
            $table->string('type')->nullable();
            $table->unsignedInteger('activations_used')->nullable();
            $table->unsignedInteger('activations_limit')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamp('support_expires_at')->nullable();
            $table->boolean('support_expired')->default(false);

            $table->timestamp('activated_at')->nullable();

            // last_validated_at only advances on a response that actually
            // reached KMD-Platform (valid or invalid); last_checked_at
            // advances on every attempt including ones that never reached
            // it — the pair is what lets the UI say "could not contact the
            // licensing server" instead of silently reusing stale data.
            $table->timestamp('last_validated_at')->nullable();
            $table->timestamp('last_checked_at')->nullable();
            $table->string('last_check_outcome')->nullable();
            $table->string('last_error_code')->nullable();
            $table->text('last_error_message')->nullable();

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('license_states');
    }
};
