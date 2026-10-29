<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * A monitored component — deliberately separate from "an internal
     * health check exists": `internal_key` maps to a HealthCheckService
     * check (or is null for a service that's only ever updated manually),
     * while `is_public` is the Super-Admin-controlled switch for whether
     * it appears on /status at all (M14: internal checks vs. publicly
     * displayed services are not the same list).
     */
    public function up(): void
    {
        Schema::create('status_services', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('description')->nullable();
            // Null for a service with no automated check (manually
            // updated via incidents only); otherwise a key HealthCheckService
            // recognises (e.g. "database", "cache", "storage").
            $table->string('internal_key')->nullable()->unique();
            $table->boolean('is_public')->default(true);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->date('monitoring_started_on')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('status_services');
    }
};
