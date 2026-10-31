<?php

namespace Tests\Feature\Public;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * The fallback for hosts where symlink() is disabled outright (confirmed
 * live: Hostinger, one domain on an account, not another on the same
 * account) — public/.htaccess only ever routes here when public/storage
 * isn't a working symlink, so this is what a real customer's uploaded
 * images depend on in exactly that situation.
 */
class StorageFallbackTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
    }

    public function test_it_serves_a_file_that_exists_on_the_public_disk(): void
    {
        Storage::disk('public')->put('media/photo.jpg', UploadedFile::fake()->image('photo.jpg')->getContent());

        $this->get('/storage/media/photo.jpg')
            ->assertOk()
            ->assertHeader('Cache-Control', 'immutable, max-age=31536000, public');
    }

    public function test_it_404s_for_a_file_that_does_not_exist(): void
    {
        $this->get('/storage/media/does-not-exist.jpg')->assertNotFound();
    }

    public function test_it_refuses_path_traversal(): void
    {
        $this->get('/storage/..%2f..%2f.env')->assertNotFound();
    }
}
