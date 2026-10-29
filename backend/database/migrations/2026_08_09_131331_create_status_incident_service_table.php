<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('status_incident_service', function (Blueprint $table) {
            $table->id();
            $table->foreignId('status_incident_id')->constrained()->cascadeOnDelete();
            $table->foreignId('status_service_id')->constrained()->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['status_incident_id', 'status_service_id'], 'incident_service_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('status_incident_service');
    }
};
