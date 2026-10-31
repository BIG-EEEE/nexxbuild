<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Additive to thumbnail_path (2026_08_11_135032), not a replacement — this is the
     * responsive WebP/AVIF optimization pipeline (ImageProcessingService::generateVariants(),
     * GenerateMediaVariants job), a separate, optional enhancement a Media row may or may
     * not have. Every existing consumer of `path`/`thumbnail_path` is unaffected.
     */
    public function up(): void
    {
        Schema::table('media', function (Blueprint $table) {
            $table->unsignedBigInteger('optimized_size')->nullable()->after('thumbnail_path');
            $table->json('variants')->nullable()->after('optimized_size');
            // PENDING/PROCESSING/COMPLETED/FAILED/SKIPPED. Existing rows backfill COMPLETED
            // with no variants — never auto-enqueued as a side effect of this migration;
            // an explicit admin "optimize existing media" action is what queues them (matches
            // how thumbnail_path itself was rolled out — additive, opt-in for pre-existing rows).
            $table->string('processing_status', 20)->default('COMPLETED')->after('variants');
            $table->text('processing_error')->nullable()->after('processing_status');

            $table->index('processing_status');
        });
    }

    public function down(): void
    {
        Schema::table('media', function (Blueprint $table) {
            $table->dropIndex(['processing_status']);
            $table->dropColumn(['optimized_size', 'variants', 'processing_status', 'processing_error']);
        });
    }
};
