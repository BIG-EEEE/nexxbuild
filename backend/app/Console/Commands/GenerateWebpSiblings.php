<?php

namespace App\Console\Commands;

use GdImage;
use Illuminate\Console\Command;
use Symfony\Component\Finder\Finder;
use Throwable;

/**
 * Writes a WebP copy beside every PNG/JPEG the public site serves
 * ("shot.png" -> "shot.png.webp"), at most 1600px on its longest side.
 * public/.htaccess then hands that copy to any browser that accepts WebP,
 * so every existing image URL (uploads, marquee, portraits) gets smaller
 * without a single template or database change; other browsers still get
 * the original.
 *
 * It also writes narrower copies for cards and phones ("shot.png.w480.webp",
 * "shot.png.w960.webp") that pages offer through srcset (ResponsiveImage.tsx).
 * A width is skipped when the image is already that narrow; .htaccess then
 * falls back to the full image, so a srcset entry can never break.
 *
 * Idempotent and cheap to re-run: a copy is only (re)made when it is
 * missing or older than its source, and is never kept when it would not
 * be smaller than the original. Scheduled hourly so new uploads follow.
 */
class GenerateWebpSiblings extends Command
{
    protected $signature = 'media:webp {--force : Rebuild every copy, even up-to-date ones}';

    protected $description = 'Create smaller WebP copies of public PNG/JPEG images for browsers that accept WebP';

    private const MAX_SIDE = 1600;

    /** Narrower copies offered to cards and phones through srcset. */
    private const WIDTHS = [480, 960];

    private const QUALITY = 80;

    /** GD holds the whole bitmap in memory; past this, leave the image alone. */
    private const MAX_PIXELS = 40_000_000;

    public function handle(): int
    {
        if (! function_exists('imagewebp')) {
            $this->warn('This PHP build has no WebP support in GD; nothing to do.');

            return self::SUCCESS;
        }

        $roots = array_filter([storage_path('app/public'), public_path('images')], 'is_dir');
        if ($roots === []) {
            return self::SUCCESS;
        }

        $made = $skipped = $failed = 0;
        $saved = 0;

        $files = Finder::create()->files()->in($roots)->name('/\.(png|jpe?g)$/i')->followLinks();

        foreach ($files as $file) {
            $source = $file->getPathname();
            $targets = [$source.'.webp' => self::MAX_SIDE];
            foreach (self::WIDTHS as $width) {
                $targets[$source.".w{$width}.webp"] = $width;
            }

            foreach ($targets as $target => $limit) {
                if (! $this->option('force') && is_file($target) && filemtime($target) >= filemtime($source)) {
                    $skipped++;

                    continue;
                }

                try {
                    // The full copy caps the longest side; narrow copies cap the width.
                    $bytes = $this->convert($source, $target, $limit, $limit !== self::MAX_SIDE);
                } catch (Throwable $e) {
                    $failed++;
                    $this->warn("Skipped {$target}: {$e->getMessage()}");

                    continue;
                }

                if ($bytes === null) {
                    $skipped++;

                    continue;
                }

                $made++;
                if ($limit === self::MAX_SIDE) {
                    $saved += $file->getSize() - $bytes;
                }
            }
        }

        $this->info(sprintf('WebP files: %d made, %d up to date or not worth it, %d failed; %s saved.', $made, $skipped, $failed, $this->human($saved)));

        return self::SUCCESS;
    }

    /** @return int|null the copy's size, or null when no copy was kept */
    private function convert(string $source, string $target, int $limit, bool $widthOnly): ?int
    {
        $info = @getimagesize($source);
        if (! $info || $info[0] * $info[1] > self::MAX_PIXELS) {
            return null;
        }

        [$width, $height, $type] = $info;

        // A narrow copy of an image that is already that narrow would be the
        // same picture again; leave it out and let .htaccess serve the full one.
        if ($widthOnly && $width <= $limit) {
            @unlink($target);

            return null;
        }
        $image = match ($type) {
            IMAGETYPE_PNG => @imagecreatefrompng($source),
            IMAGETYPE_JPEG => @imagecreatefromjpeg($source),
            default => false,
        };
        if (! $image instanceof GdImage) {
            return null;
        }

        $scale = min(1, $limit / ($widthOnly ? $width : max($width, $height)));
        if ($scale < 1) {
            $resized = imagecreatetruecolor(max(1, (int) round($width * $scale)), max(1, (int) round($height * $scale)));
            imagealphablending($resized, false);
            imagesavealpha($resized, true);
            imagecopyresampled($resized, $image, 0, 0, 0, 0, imagesx($resized), imagesy($resized), $width, $height);
            imagedestroy($image);
            $image = $resized;
        } else {
            imagepalettetotruecolor($image);
            imagealphablending($image, false);
            imagesavealpha($image, true);
        }

        $tmp = $target.'.tmp';
        $ok = imagewebp($image, $tmp, self::QUALITY);
        imagedestroy($image);

        clearstatcache(true, $tmp);
        if (! $ok || ! is_file($tmp) || filesize($tmp) === 0 || filesize($tmp) >= filesize($source)) {
            @unlink($tmp);
            @unlink($target);

            return null;
        }

        rename($tmp, $target);
        clearstatcache(true, $target);

        return (int) filesize($target);
    }

    private function human(int $bytes): string
    {
        return $bytes >= 1048576 ? round($bytes / 1048576, 1).' MB' : round($bytes / 1024).' KB';
    }
}
