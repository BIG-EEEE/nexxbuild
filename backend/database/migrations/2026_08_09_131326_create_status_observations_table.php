<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * One row per heartbeat per service (M14 status:heartbeat command).
     * This is the only source uptime/history is ever computed from — no
     * fabricated bars, no invented history. The composite index is what
     * keeps a public status-page request cheap once this table has
     * months of history: every real query here is "this service, this
     * date range", never a full-table scan.
     */
    public function up(): void
    {
        Schema::create('status_observations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('status_service_id')->constrained()->cascadeOnDelete();
            $table->enum('status', ['operational', 'degraded', 'outage']);
            $table->string('note')->nullable();
            $table->timestamp('checked_at');
            $table->timestamps();

            $table->index(['status_service_id', 'checked_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('status_observations');
    }
};
