<?php

namespace App\Jobs;

use App\Models\Media;
use App\Services\Media\ImageProcessingService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Storage;

/**
 * Dispatched only for images MediaController judged too large to thumbnail
 * synchronously in the upload request (see ImageProcessingService's byte
 * budget). This is a soft dependency, not a hard one — the app is designed
 * to run on shared hosting with no queue worker guaranteed to be running.
 * If nothing ever processes the `database` queue, this job simply never
 * runs, `thumbnail_path` stays null forever, and every consumer already
 * falls back to the original image. Nothing breaks either way.
 */
class GenerateMediaThumbnail implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 1;

    public function __construct(public readonly int $mediaId) {}

    public function handle(ImageProcessingService $processor): void
    {
        $media = Media::find($this->mediaId);

        if (! $media || $media->thumbnail_path || ! $media->width || ! $media->height) {
            return;
        }

        $disk = Storage::disk($media->disk);
        $sourceRelativePath = 'media/'.$media->filename;

        if (! $disk->exists($sourceRelativePath)) {
            return;
        }

        $result = $processor->generateThumbnail(
            $disk->path($sourceRelativePath),
            $media->mime_type,
            $media->width,
            $media->height,
        );

        if ($result === null) {
            return;
        }

        $thumbRelativePath = 'media/thumbs/thumb_'.pathinfo($media->filename, PATHINFO_FILENAME).'.'.$result['extension'];
        $disk->put($thumbRelativePath, $result['binary']);

        $media->update(['thumbnail_path' => '/storage/'.$thumbRelativePath]);
    }
}
