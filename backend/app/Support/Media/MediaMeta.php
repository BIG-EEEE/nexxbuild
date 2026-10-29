<?php

namespace App\Support\Media;

use App\Models\Media;

/**
 * Looks up an image's size and alt text in the media library by its public path, so an editor who
 * picks an image from the library does not have to type its dimensions. The website needs
 * width, height and alt for every image it shows.
 */
final class MediaMeta
{
    /**
     * @return array{width: int, height: int, alt: string|null}|null
     */
    public static function lookup(?string $path): ?array
    {
        $path = trim((string) $path);
        if ($path === '') {
            return null;
        }

        $media = Media::query()->where('path', $path)->first();
        if (! $media || ! $media->width || ! $media->height) {
            return null;
        }

        return ['width' => (int) $media->width, 'height' => (int) $media->height, 'alt' => $media->alt_text ?: null];
    }
}
