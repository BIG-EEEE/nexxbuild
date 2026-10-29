<?php

namespace Tests\Unit\Services\Media;

use App\Services\Media\ImageProcessingService;
use Tests\TestCase;

class ImageProcessingServiceTest extends TestCase
{
    private function service(int $maxSafePixels = 40_000_000, int $syncByteBudget = 12_000_000): ImageProcessingService
    {
        return new ImageProcessingService(
            maxSafePixels: $maxSafePixels,
            thumbnailMaxDimension: 480,
            syncByteBudget: $syncByteBudget,
            variantMaxDimensions: ['thumb' => 200, 'small' => 480, 'medium' => 960, 'large' => 1600],
        );
    }

    public function test_a_normal_image_is_safe_to_process(): void
    {
        $this->assertTrue($this->service()->isSafeToProcess(1920, 1080));
    }

    /**
     * Phase 5's core requirement: an 8000x8000 image is 64 megapixels —
     * comfortably over any sane safe-pixel ceiling — and must be rejected
     * for processing without ever calling into GD.
     */
    public function test_an_extremely_large_dimension_image_is_not_safe_to_process(): void
    {
        $this->assertFalse($this->service()->isSafeToProcess(8000, 8000));
    }

    public function test_zero_or_negative_dimensions_are_never_safe(): void
    {
        $service = $this->service();
        $this->assertFalse($service->isSafeToProcess(0, 100));
        $this->assertFalse($service->isSafeToProcess(100, 0));
    }

    public function test_decoded_byte_estimate_is_width_times_height_times_four(): void
    {
        $this->assertSame(1920 * 1080 * 4, $this->service()->decodedByteEstimate(1920, 1080));
    }

    public function test_a_small_image_processes_synchronously(): void
    {
        $this->assertTrue($this->service(syncByteBudget: 12_000_000)->shouldProcessSynchronously(800, 600));
    }

    public function test_a_large_but_safe_image_is_deferred_to_the_queue(): void
    {
        // Safe (under 40MP) but its decoded bitmap (2000*1500*4 = 12MB)
        // exceeds a small sync budget — must be queued, not processed inline.
        $service = $this->service(maxSafePixels: 40_000_000, syncByteBudget: 1_000_000);
        $this->assertTrue($service->isSafeToProcess(2000, 1500));
        $this->assertFalse($service->shouldProcessSynchronously(2000, 1500));
    }

    public function test_generate_thumbnail_returns_null_for_unsafe_dimensions_without_touching_gd(): void
    {
        $service = $this->service(maxSafePixels: 100);

        $result = $service->generateThumbnail('/nonexistent/path.jpg', 'image/jpeg', 4000, 3000);

        $this->assertNull($result);
    }

    public function test_generate_thumbnail_returns_null_for_an_unsupported_mime_type(): void
    {
        $service = $this->service();

        $result = $service->generateThumbnail(__FILE__, 'application/pdf', 800, 600);

        $this->assertNull($result);
    }

    public function test_generate_thumbnail_produces_a_scaled_down_jpeg(): void
    {
        $source = imagecreatetruecolor(800, 600);
        $path = tempnam(sys_get_temp_dir(), 'img').'.jpg';
        imagejpeg($source, $path);
        imagedestroy($source);

        $service = $this->service();
        $result = $service->generateThumbnail($path, 'image/jpeg', 800, 600);

        $this->assertNotNull($result);
        $this->assertSame('jpg', $result['extension']);
        $this->assertNotEmpty($result['binary']);

        $decoded = imagecreatefromstring($result['binary']);
        $this->assertNotFalse($decoded);
        // Longest side capped at the configured thumbnail dimension (480).
        $this->assertLessThanOrEqual(480, imagesx($decoded));
        $this->assertLessThanOrEqual(480, imagesy($decoded));

        unlink($path);
    }

    public function test_generate_thumbnail_preserves_png_transparency_by_outputting_png(): void
    {
        $source = imagecreatetruecolor(400, 300);
        imagealphablending($source, false);
        imagesavealpha($source, true);
        $path = tempnam(sys_get_temp_dir(), 'img').'.png';
        imagepng($source, $path);
        imagedestroy($source);

        $service = $this->service();
        $result = $service->generateThumbnail($path, 'image/png', 400, 300);

        $this->assertNotNull($result);
        $this->assertSame('png', $result['extension']);

        unlink($path);
    }

    private function makeJpeg(int $width, int $height): string
    {
        $source = imagecreatetruecolor($width, $height);
        $path = tempnam(sys_get_temp_dir(), 'img').'.jpg';
        imagejpeg($source, $path);
        imagedestroy($source);

        return $path;
    }

    public function test_generate_variants_returns_null_for_unsafe_dimensions(): void
    {
        $service = $this->service(maxSafePixels: 100);

        $this->assertNull($service->generateVariants('/nonexistent/path.jpg', 'image/jpeg', 4000, 3000));
    }

    public function test_generate_variants_returns_null_for_an_unsupported_mime_type(): void
    {
        $this->assertNull($this->service()->generateVariants(__FILE__, 'application/pdf', 800, 600));
    }

    public function test_generate_variants_produces_every_configured_size_in_webp(): void
    {
        $path = $this->makeJpeg(2000, 1000);

        $result = $this->service()->generateVariants($path, 'image/jpeg', 2000, 1000);

        $this->assertNotNull($result);
        foreach (['thumb', 'small', 'medium', 'large'] as $size) {
            $this->assertArrayHasKey($size, $result['variants']);
            $this->assertArrayHasKey('webp', $result['variants'][$size]);
            $this->assertNotEmpty($result['variants'][$size]['webp']);
        }

        unlink($path);
    }

    public function test_generate_variants_includes_avif_when_gd_supports_it(): void
    {
        if (! function_exists('imageavif')) {
            $this->markTestSkipped('This GD build has no AVIF support.');
        }

        $path = $this->makeJpeg(1200, 800);
        $result = $this->service()->generateVariants($path, 'image/jpeg', 1200, 800);

        $this->assertNotEmpty($result['variants']['large']['avif']);

        unlink($path);
    }

    public function test_generate_variants_never_upscales_a_small_source_image(): void
    {
        $path = $this->makeJpeg(100, 100);

        $result = $this->service()->generateVariants($path, 'image/jpeg', 100, 100);

        $this->assertSame(100, $result['variants']['large']['width']);
        $this->assertSame(100, $result['variants']['large']['height']);

        unlink($path);
    }

    public function test_generate_variants_only_includes_a_fallback_on_the_effectively_largest_size(): void
    {
        $path = $this->makeJpeg(2000, 1000);

        $result = $this->service()->generateVariants($path, 'image/jpeg', 2000, 1000);

        $this->assertArrayHasKey('fallback', $result['variants']['large']);
        $this->assertArrayNotHasKey('fallback', $result['variants']['thumb']);
        $this->assertArrayNotHasKey('fallback', $result['variants']['small']);
        $this->assertArrayNotHasKey('fallback', $result['variants']['medium']);

        unlink($path);
    }

    public function test_generate_variants_optimized_size_is_the_large_webp_variants_size(): void
    {
        $path = $this->makeJpeg(2000, 1000);

        $result = $this->service()->generateVariants($path, 'image/jpeg', 2000, 1000);

        $this->assertSame(strlen($result['variants']['large']['webp']), $result['optimizedSize']);

        unlink($path);
    }

    public function test_generate_variants_returns_null_when_gd_lacks_webp_support(): void
    {
        $service = new ImageProcessingService(
            maxSafePixels: 40_000_000,
            thumbnailMaxDimension: 480,
            syncByteBudget: 12_000_000,
            variantMaxDimensions: ['thumb' => 200],
        );

        if (! function_exists('imagewebp')) {
            $path = $this->makeJpeg(800, 600);
            $this->assertNull($service->generateVariants($path, 'image/jpeg', 800, 600));
            unlink($path);
        } else {
            $this->markTestSkipped('This GD build has WebP support — nothing to assert here.');
        }
    }
}
