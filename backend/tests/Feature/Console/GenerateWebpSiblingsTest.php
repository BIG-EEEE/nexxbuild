<?php

namespace Tests\Feature\Console;

use Illuminate\Support\Facades\File;
use Tests\TestCase;

class GenerateWebpSiblingsTest extends TestCase
{
    private string $dir;

    protected function setUp(): void
    {
        parent::setUp();

        if (! function_exists('imagewebp')) {
            $this->markTestSkipped('GD has no WebP support in this PHP build.');
        }

        $this->dir = storage_path('app/public/webp-test-'.uniqid());
        File::ensureDirectoryExists($this->dir);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->dir);

        parent::tearDown();
    }

    private function noisyPng(string $path, int $width, int $height): void
    {
        $image = imagecreatetruecolor($width, $height);
        for ($x = 0; $x < $width; $x += 4) {
            for ($y = 0; $y < $height; $y += 4) {
                imagefilledrectangle($image, $x, $y, $x + 3, $y + 3, imagecolorallocate($image, mt_rand(0, 255), mt_rand(0, 255), mt_rand(0, 255)));
            }
        }
        imagepng($image, $path);
        imagedestroy($image);
    }

    public function test_it_writes_a_smaller_webp_copy_capped_at_1600px(): void
    {
        $png = $this->dir.'/shot.png';
        $this->noisyPng($png, 2400, 1200);

        $this->artisan('media:webp')->assertSuccessful();

        $this->assertFileExists($png.'.webp');
        $this->assertLessThan(filesize($png), filesize($png.'.webp'));
        [$width, $height] = getimagesize($png.'.webp');
        $this->assertSame([1600, 800], [$width, $height]);
        $this->assertFileExists($png, 'the original is never touched');

        // Narrow copies for cards and phones, capped by width.
        $this->assertSame(480, getimagesize($png.'.w480.webp')[0]);
        $this->assertSame(960, getimagesize($png.'.w960.webp')[0]);
    }

    public function test_an_up_to_date_copy_is_left_alone(): void
    {
        $png = $this->dir.'/shot.png';
        $this->noisyPng($png, 400, 300);
        $this->artisan('media:webp')->assertSuccessful();
        touch($png.'.webp', time() + 60);
        $before = filemtime($png.'.webp');

        $this->artisan('media:webp')->assertSuccessful();

        clearstatcache();
        $this->assertSame($before, filemtime($png.'.webp'));
    }

    public function test_no_narrow_copy_is_made_for_an_image_already_that_narrow(): void
    {
        $png = $this->dir.'/small.png';
        $this->noisyPng($png, 400, 300);

        $this->artisan('media:webp')->assertSuccessful();

        $this->assertFileDoesNotExist($png.'.w480.webp');
        $this->assertFileDoesNotExist($png.'.w960.webp');
    }
}
