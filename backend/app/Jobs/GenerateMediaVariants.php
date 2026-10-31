<?php

namespace App\Jobs;

use App\Models\Media;
use App\Services\Media\ImageProcessingService;
use App\Services\Media\MediaVariantStorage;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Storage;

/**
 * The optimization-pipeline counterpart to GenerateMediaThumbnail — same soft-dependency
 * design: dispatched only when MediaController judges an image too large to process
 * synchronously, and if nothing ever processes the `database` queue, `variants` simply
 * stays null forever and every consumer (Media::urlFor()) already falls back to the
 * original. Nothing breaks either way.
 */
class GenerateMediaVariants implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 1;

    public function __construct(public readonly int $mediaId) {}

    public function handle(ImageProcessingService $processor): void
    {
        $media = Media::find($this->mediaId);

        if (! $media || $media->variants || ! $media->width || ! $media->height) {
            return;
        }

        $media->update(['processing_status' => 'PROCESSING']);

        $disk = Storage::disk($media->disk);
        $sourceRelativePath = 'media/'.$media->filename;

        if (! $disk->exists($sourceRelativePath)) {
            $media->update(['processing_status' => 'FAILED', 'processing_error' => 'Source file missing.']);

            return;
        }

        $result = $processor->generateVariants(
            $disk->path($sourceRelativePath),
            $media->mime_type,
            $media->width,
            $media->height,
        );

        if ($result === null) {
            // Unsupported format, unsafe dimensions, or no WebP support — never treated as
            // an error state; the original image already serves every consumer on its own.
            $media->update(['processing_status' => 'SKIPPED']);

            return;
        }

        $stored = MediaVariantStorage::persist($disk, $media, $result['variants']);

        $media->update([
            'variants' => $stored,
            'optimized_size' => $result['optimizedSize'],
            'processing_status' => 'COMPLETED',
            'processing_error' => null,
        ]);
    }
}
