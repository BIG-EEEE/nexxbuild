<?php

namespace App\Support\Api;

/**
 * Turns a stored image path into the {url, width, height, alt} shape the frontend validates.
 *
 * - "https://…" is kept as is.
 * - "/storage/…" (this app's public disk) becomes absolute on the CMS origin.
 * - Any other root-relative path ("/work/x.webp") belongs to the Next.js site and stays relative.
 * An image without alt text or dimensions is not emitted: the frontend rejects such images, and a
 * missing picture is better than a record that fails validation.
 */
final class PublicMedia
{
    /**
     * @return array{url: string, width: int, height: int, alt: string}|null
     */
    public static function make(?string $path, ?int $width, ?int $height, ?string $alt): ?array
    {
        $path = trim((string) $path);
        $alt = trim((string) $alt);

        if ($path === '' || $alt === '' || ! $width || ! $height || $width < 1 || $height < 1) {
            return null;
        }

        return ['url' => self::url($path), 'width' => $width, 'height' => $height, 'alt' => $alt];
    }

    public static function url(string $path): string
    {
        if (str_starts_with($path, 'https://')) {
            return $path;
        }
        if (str_starts_with($path, '/storage/')) {
            return rtrim((string) config('app.url'), '/').$path;
        }

        return str_starts_with($path, '/') ? $path : '/'.$path;
    }

    /**
     * A catalogue logo or icon: a media library file (absolute on the CMS origin, so the website can
     * display it) or a root-relative path that belongs to the website. Anything else is not emitted.
     */
    public static function asset(?string $path): ?string
    {
        $path = trim((string) $path);

        if (str_starts_with($path, '/storage/')) {
            return self::url($path);
        }

        return str_starts_with($path, '/') && ! str_starts_with($path, '//') ? $path : null;
    }

    /** @deprecated use asset(): kept for callers that only accept website paths. */
    public static function localPath(?string $path): ?string
    {
        return self::asset($path);
    }
}
