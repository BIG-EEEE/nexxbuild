<?php

namespace App\Services\Media;

use App\Models\Media;
use Illuminate\Contracts\Filesystem\Filesystem;

/**
 * Writes ImageProcessingService::generateVariants()'s in-memory binaries to disk and
 * returns the URL-bearing structure that actually gets stored on Media::variants —
 * shared by GenerateMediaVariants (queued path) and MediaController (synchronous path)
 * so both write to the exact same location with the exact same JSON shape.
 */
class MediaVariantStorage
{
    /**
     * @param  array<string, array{webp: string, avif?: string, fallback?: string, fallbackExtension?: string, width: int, height: int}>  $variants
     * @return array<string, array{webp: string, avif?: string, fallback?: string, width: int, height: int}>
     */
    public static function persist(Filesystem $disk, Media $media, array $variants): array
    {
        $stored = [];

        foreach ($variants as $name => $entry) {
            $webpPath = "media/variants/{$media->id}/{$name}.webp";
            $disk->put($webpPath, $entry['webp']);

            $out = [
                'webp' => '/storage/'.$webpPath,
                'width' => $entry['width'],
                'height' => $entry['height'],
            ];

            if (isset($entry['avif'])) {
                $avifPath = "media/variants/{$media->id}/{$name}.avif";
                $disk->put($avifPath, $entry['avif']);
                $out['avif'] = '/storage/'.$avifPath;
            }

            if (isset($entry['fallback'], $entry['fallbackExtension'])) {
                $fallbackPath = "media/variants/{$media->id}/{$name}.{$entry['fallbackExtension']}";
                $disk->put($fallbackPath, $entry['fallback']);
                $out['fallback'] = '/storage/'.$fallbackPath;
            }

            $stored[$name] = $out;
        }

        return $stored;
    }
}
