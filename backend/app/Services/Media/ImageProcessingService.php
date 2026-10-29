<?php

namespace App\Services\Media;

/**
 * GD-based thumbnail generation with an explicit safety gate on decoded
 * bitmap size — Hostinger production runs at 512M memory_limit (confirmed
 * live, not assumed), and a WxH image decodes to roughly width * height * 4
 * bytes regardless of its compressed file size on disk. Every method here
 * degrades gracefully: an image outside the safe range is never fatal, it
 * simply isn't thumbnailed, and callers must treat the original as the
 * fallback.
 */
class ImageProcessingService
{
    /**
     * @param  array<string, int>  $variantMaxDimensions  Named size => max longest-side pixels.
     */
    public function __construct(
        private readonly int $maxSafePixels,
        private readonly int $thumbnailMaxDimension,
        private readonly int $syncByteBudget,
        private readonly array $variantMaxDimensions = [],
    ) {}

    public function isSafeToProcess(int $width, int $height): bool
    {
        return $width > 0 && $height > 0 && ($width * $height) <= $this->maxSafePixels;
    }

    /**
     * Rough estimate of GD's decoded bitmap size in bytes — 4 bytes/pixel
     * (RGBA truecolor), the worst case regardless of source format.
     */
    public function decodedByteEstimate(int $width, int $height): int
    {
        return $width * $height * 4;
    }

    public function shouldProcessSynchronously(int $width, int $height): bool
    {
        return $this->decodedByteEstimate($width, $height) <= $this->syncByteBudget;
    }

    /**
     * @return array{binary: string, extension: string}|null Null if the
     *                                                       image is unsafe to decode, an unsupported format, or GD fails —
     *                                                       never throws.
     */
    public function generateThumbnail(string $sourcePath, string $mimeType, int $width, int $height): ?array
    {
        if (! $this->isSafeToProcess($width, $height) || ! extension_loaded('gd')) {
            return null;
        }

        $source = match ($mimeType) {
            'image/jpeg' => @imagecreatefromjpeg($sourcePath),
            'image/png' => @imagecreatefrompng($sourcePath),
            'image/webp' => function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($sourcePath) : false,
            default => false,
        };

        if ($source === false) {
            return null;
        }

        $longestSide = max($width, $height);
        $scale = min(1.0, $this->thumbnailMaxDimension / $longestSide);
        $thumbWidth = max(1, (int) round($width * $scale));
        $thumbHeight = max(1, (int) round($height * $scale));

        $thumb = imagecreatetruecolor($thumbWidth, $thumbHeight);

        // PNG output preserves transparency; every other source format is
        // flattened to JPEG, which is both smaller and universally decodable
        // regardless of the server's WebP support.
        $outputAsPng = $mimeType === 'image/png';

        if ($outputAsPng) {
            imagealphablending($thumb, false);
            imagesavealpha($thumb, true);
            $transparent = imagecolorallocatealpha($thumb, 0, 0, 0, 127);
            imagefill($thumb, 0, 0, $transparent);
        }

        imagecopyresampled($thumb, $source, 0, 0, 0, 0, $thumbWidth, $thumbHeight, $width, $height);
        imagedestroy($source);

        ob_start();
        if ($outputAsPng) {
            imagepng($thumb, null, 6);
        } else {
            imagejpeg($thumb, null, 82);
        }
        $binary = ob_get_clean();
        imagedestroy($thumb);

        if ($binary === false || $binary === '') {
            return null;
        }

        return [
            'binary' => $binary,
            'extension' => $outputAsPng ? 'png' : 'jpg',
        ];
    }

    /**
     * The optimization-pipeline counterpart to generateThumbnail() above — same GD toolchain,
     * same safety gate (isSafeToProcess), but produces the full responsive WebP(+AVIF)+fallback
     * variant set instead of one JPEG/PNG thumbnail. Additive: callers keep using
     * generateThumbnail()/thumbnail_path exactly as before; this is a separate, optional
     * enhancement a Media row may or may not have.
     *
     * @return array{
     *     variants: array<string, array{webp: string, avif?: string, fallback?: string, fallbackExtension?: string, width: int, height: int}>,
     *     optimizedSize: int,
     * }|null Null if unsafe to decode, an unsupported format, GD lacks WebP support, or GD fails — never throws.
     */
    public function generateVariants(string $sourcePath, string $mimeType, int $width, int $height): ?array
    {
        if (! $this->isSafeToProcess($width, $height) || ! extension_loaded('gd')) {
            return null;
        }

        if (! function_exists('imagewebp')) {
            return null;
        }

        $source = match ($mimeType) {
            'image/jpeg' => @imagecreatefromjpeg($sourcePath),
            'image/png' => @imagecreatefrompng($sourcePath),
            'image/webp' => @imagecreatefromwebp($sourcePath),
            default => false,
        };

        if ($source === false) {
            return null;
        }

        $isPng = $mimeType === 'image/png';
        $avifSupported = function_exists('imageavif');
        $originalLongestSide = max($width, $height);

        $variants = [];
        $optimizedSize = 0;

        foreach ($this->variantMaxDimensions as $name => $maxDimension) {
            $scale = min(1.0, $maxDimension / $originalLongestSide);
            $variantWidth = max(1, (int) round($width * $scale));
            $variantHeight = max(1, (int) round($height * $scale));

            $resized = imagecreatetruecolor($variantWidth, $variantHeight);

            if ($isPng) {
                imagealphablending($resized, false);
                imagesavealpha($resized, true);
                $transparent = imagecolorallocatealpha($resized, 0, 0, 0, 127);
                imagefill($resized, 0, 0, $transparent);
            }

            imagecopyresampled($resized, $source, 0, 0, 0, 0, $variantWidth, $variantHeight, $width, $height);

            ob_start();
            imagewebp($resized, null, 82);
            $webpBinary = (string) ob_get_clean();

            if ($webpBinary === '') {
                imagedestroy($resized);

                continue;
            }

            $entry = ['webp' => $webpBinary, 'width' => $variantWidth, 'height' => $variantHeight];

            if ($avifSupported) {
                ob_start();
                @imageavif($resized, null, 60);
                $avifBinary = (string) ob_get_clean();
                if ($avifBinary !== '') {
                    $entry['avif'] = $avifBinary;
                }
            }

            // Same-size fallback only on the effectively-largest variant (the named "large"
            // size, or whichever variant turned out largest because the source itself was
            // smaller than "large") — mirrors generateThumbnail()'s format-flattening rule.
            if ($name === 'large' || $maxDimension >= $originalLongestSide) {
                ob_start();
                if ($isPng) {
                    imagepng($resized, null, 6);
                } else {
                    imagejpeg($resized, null, 82);
                }
                $fallbackBinary = (string) ob_get_clean();
                if ($fallbackBinary !== '') {
                    $entry['fallback'] = $fallbackBinary;
                    $entry['fallbackExtension'] = $isPng ? 'png' : 'jpg';
                }
            }

            imagedestroy($resized);
            $variants[$name] = $entry;
            $optimizedSize = strlen($webpBinary);
        }

        imagedestroy($source);

        if ($variants === []) {
            return null;
        }

        return ['variants' => $variants, 'optimizedSize' => $optimizedSize];
    }
}
