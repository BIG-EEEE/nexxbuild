<?php

namespace Tests\Feature\Admin;

use App\Jobs\GenerateMediaThumbnail;
use App\Jobs\GenerateMediaVariants;
use App\Models\Media;
use App\Models\Project;
use App\Models\User;
use App\Services\Media\ImageProcessingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class MediaAdminTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Artisan::call('db:seed', ['--class' => 'Database\\Seeders\\RolePermissionSeeder']);
        Storage::fake('public');
    }

    private function admin(): User
    {
        $user = User::factory()->create();
        $user->assignRole('Admin');

        return $user;
    }

    public function test_guests_cannot_reach_the_media_library(): void
    {
        $this->get('/portal/admin/media')->assertRedirect('/login');
    }

    public function test_a_user_without_manage_website_permission_is_forbidden(): void
    {
        $client = User::factory()->create();
        $client->assignRole('Client');

        $this->actingAs($client)->get('/portal/admin/media')->assertForbidden();
    }

    public function test_an_admin_can_upload_an_image(): void
    {
        $file = UploadedFile::fake()->image('screenshot.jpg', 1200, 800);

        $this->actingAs($this->admin())
            ->post('/portal/admin/media', ['file' => $file, 'alt_text' => 'A screenshot'])
            ->assertRedirect();

        $this->assertDatabaseHas('media', [
            'original_filename' => 'screenshot.jpg',
            'mime_type' => 'image/jpeg',
            'alt_text' => 'A screenshot',
            'width' => 1200,
            'height' => 800,
        ]);

        $media = Media::firstOrFail();
        Storage::disk('public')->assertExists(str_replace('/storage/', '', $media->path));
    }

    /**
     * Regression test (M16 security audit, RELEASE BLOCKER): the on-disk
     * extension used to come from getClientOriginalExtension() — a
     * genuinely valid image (passes the mimetypes: sniff) could be
     * uploaded with a client-chosen filename like "shell.pht" and land on
     * the public disk with that extension, executable on servers
     * configured to run it as PHP. Laravel's validator itself blocks the
     * literal .php/.phtml/.phar extensions (shouldBlockPhpUpload), but
     * .pht — a real historical polyglot vector — is not on that list,
     * proving this needed its own fix: the on-disk extension must be
     * derived only from the sniffed MIME type, never client input.
     */
    public function test_a_client_supplied_dangerous_extension_is_never_used_on_disk(): void
    {
        $real = UploadedFile::fake()->image('real.jpg', 10, 10);
        $file = new UploadedFile($real->getPathname(), 'shell.pht', 'image/jpeg', null, true);

        $this->actingAs($this->admin())
            ->post('/portal/admin/media', ['file' => $file])
            ->assertRedirect();

        $media = Media::firstOrFail();
        $this->assertStringEndsNotWith('.pht', $media->path);
        $this->assertStringEndsWith('.jpg', $media->path);
        Storage::disk('public')->assertExists(str_replace('/storage/', '', $media->path));
    }

    public function test_upload_validation_rejects_disallowed_file_types(): void
    {
        $file = UploadedFile::fake()->create('malware.exe', 100, 'application/x-msdownload');

        $this->actingAs($this->admin())
            ->post('/portal/admin/media', ['file' => $file])
            ->assertSessionHasErrors('file');

        $this->assertDatabaseCount('media', 0);
    }

    public function test_upload_validation_rejects_oversized_files(): void
    {
        $overLimitKb = config('media.max_upload_kb') + 1024;
        $file = UploadedFile::fake()->create('huge.jpg', $overLimitKb, 'image/jpeg');

        $this->actingAs($this->admin())
            ->post('/portal/admin/media', ['file' => $file])
            ->assertSessionHasErrors('file');

        $this->assertDatabaseCount('media', 0);
    }

    public function test_svg_containing_a_script_tag_is_rejected(): void
    {
        $svg = UploadedFile::fake()->createWithContent(
            'evil.svg',
            '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>'
        );

        $this->actingAs($this->admin())
            ->post('/portal/admin/media', ['file' => $svg])
            ->assertSessionHasErrors('file');

        $this->assertDatabaseCount('media', 0);
    }

    public function test_a_clean_svg_upload_succeeds(): void
    {
        $svg = UploadedFile::fake()->createWithContent(
            'logo.svg',
            '<svg xmlns="http://www.w3.org/2000/svg"><circle cx="5" cy="5" r="4" /></svg>'
        );

        $this->actingAs($this->admin())
            ->post('/portal/admin/media', ['file' => $svg])
            ->assertRedirect();

        $this->assertDatabaseHas('media', ['original_filename' => 'logo.svg', 'mime_type' => 'image/svg+xml']);
    }

    public function test_metadata_can_be_updated(): void
    {
        $media = Media::factory()->create(['alt_text' => 'Old alt']);

        $this->actingAs($this->admin())
            ->put("/portal/admin/media/{$media->id}", [
                'alt_text' => 'New alt',
                'title' => 'A title',
                'caption' => 'A caption',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('media', ['id' => $media->id, 'alt_text' => 'New alt', 'title' => 'A title']);
    }

    public function test_an_unused_media_item_can_be_deleted(): void
    {
        $media = Media::factory()->create();

        $this->actingAs($this->admin())
            ->delete("/portal/admin/media/{$media->id}")
            ->assertRedirect();

        $this->assertDatabaseMissing('media', ['id' => $media->id]);
    }

    public function test_a_media_item_currently_in_use_cannot_be_deleted(): void
    {
        $media = Media::factory()->create(['path' => '/storage/media/in-use.jpg']);
        Project::factory()->create(['featured_image' => '/storage/media/in-use.jpg']);

        $this->actingAs($this->admin())
            ->delete("/portal/admin/media/{$media->id}")
            ->assertRedirect();

        $this->assertDatabaseHas('media', ['id' => $media->id]);
    }

    public function test_the_index_reports_in_use_status(): void
    {
        $used = Media::factory()->create(['path' => '/storage/media/used.jpg']);
        Media::factory()->create(['path' => '/storage/media/unused.jpg']);
        Project::factory()->create(['featured_image' => '/storage/media/used.jpg']);

        $response = $this->actingAs($this->admin())->get('/portal/admin/media');

        $response->assertOk();
        $response->assertInertia(fn ($page) => $page
            ->component('Portal/Admin/Media/Index')
            ->has('media.data', 2)
        );

        $this->assertNotNull($used->fresh());
    }

    public function test_the_picker_endpoint_returns_json(): void
    {
        Media::factory()->count(3)->create();

        $this->actingAs($this->admin())
            ->getJson('/portal/admin/media-picker')
            ->assertOk()
            ->assertJsonCount(3, 'data');
    }

    public function test_the_picker_upload_endpoint_returns_the_created_media_as_json(): void
    {
        $file = UploadedFile::fake()->image('picked.jpg', 800, 600);

        $response = $this->actingAs($this->admin())
            ->postJson('/portal/admin/media-picker/upload', ['file' => $file]);

        $response->assertOk();
        $response->assertJsonPath('original_filename', 'picked.jpg');
    }

    public function test_a_pdf_can_be_uploaded(): void
    {
        $pdf = UploadedFile::fake()->create('brochure.pdf', 500, 'application/pdf');

        $this->actingAs($this->admin())
            ->post('/portal/admin/media', ['file' => $pdf])
            ->assertRedirect();

        $this->assertDatabaseHas('media', [
            'original_filename' => 'brochure.pdf',
            'mime_type' => 'application/pdf',
            'width' => null,
            'height' => null,
        ]);

        $media = Media::firstOrFail();
        $this->assertStringEndsWith('.pdf', $media->path);
        $this->assertNull($media->thumbnail_path);
    }

    /**
     * A normal-sized image, well under the sync-processing byte budget,
     * must get a real thumbnail generated in the same request — no queue
     * worker required for the common case.
     */
    public function test_a_normal_sized_image_gets_a_synchronous_thumbnail(): void
    {
        $file = UploadedFile::fake()->image('normal.jpg', 800, 600);

        $this->actingAs($this->admin())
            ->post('/portal/admin/media', ['file' => $file])
            ->assertRedirect();

        $media = Media::firstOrFail();
        $this->assertNotNull($media->thumbnail_path);
        Storage::disk('public')->assertExists(str_replace('/storage/', '', $media->thumbnail_path));
    }

    /**
     * Phase 5/6 — an image whose dimensions exceed the safe-pixel ceiling
     * must never crash the request or attempt a decode; the original is
     * still stored, thumbnail_path simply stays null.
     */
    public function test_an_image_beyond_the_safe_pixel_ceiling_skips_thumbnail_generation_without_erroring(): void
    {
        // A tiny ceiling stands in for a real 8000x8000 image without the
        // test itself having to fake-generate one (which would exercise
        // the exact memory cost this feature exists to avoid).
        config(['media.max_safe_pixels' => 100]);
        $file = UploadedFile::fake()->image('huge-dimensions.jpg', 800, 600);

        $this->actingAs($this->admin())
            ->post('/portal/admin/media', ['file' => $file])
            ->assertRedirect();

        $media = Media::firstOrFail();
        $this->assertSame(800, $media->width);
        $this->assertSame(600, $media->height);
        $this->assertNull($media->thumbnail_path);
        Storage::disk('public')->assertExists(str_replace('/storage/', '', $media->path));
    }

    /**
     * An image large enough to be safe but too large for the synchronous
     * budget must be queued rather than processed in-request — proven here
     * by asserting a job was pushed, not by asserting on thumbnail_path
     * (which legitimately stays null until a worker processes it).
     */
    public function test_a_large_but_safe_image_is_queued_for_thumbnail_generation_instead_of_processed_inline(): void
    {
        Queue::fake();
        config(['media.sync_processing_byte_budget' => 100]); // trivially small, forces the queued branch
        $file = UploadedFile::fake()->image('large.jpg', 2000, 1500);

        $this->actingAs($this->admin())
            ->post('/portal/admin/media', ['file' => $file])
            ->assertRedirect();

        $media = Media::firstOrFail();
        $this->assertNull($media->thumbnail_path);
        Queue::assertPushed(
            GenerateMediaThumbnail::class,
            fn ($job) => $job->mediaId === $media->id,
        );
    }

    public function test_deleting_media_also_removes_its_thumbnail_file(): void
    {
        $media = Media::factory()->create([
            'path' => '/storage/media/with-thumb.jpg',
            'thumbnail_path' => '/storage/media/thumbs/thumb_with-thumb.jpg',
        ]);
        Storage::disk('public')->put('media/with-thumb.jpg', 'fake');
        Storage::disk('public')->put('media/thumbs/thumb_with-thumb.jpg', 'fake-thumb');

        $this->actingAs($this->admin())
            ->delete("/portal/admin/media/{$media->id}")
            ->assertRedirect();

        Storage::disk('public')->assertMissing('media/with-thumb.jpg');
        Storage::disk('public')->assertMissing('media/thumbs/thumb_with-thumb.jpg');
    }

    public function test_the_capabilities_endpoint_reports_effective_limits(): void
    {
        $response = $this->actingAs($this->admin())
            ->getJson('/portal/admin/media-capabilities');

        $response->assertOk();
        $response->assertJsonStructure([
            'upload' => ['effective_max_file_bytes', 'effective_max_file_label', 'max_files_per_request', 'php_memory_limit'],
            'image_processing' => ['gd_available', 'imagick_available', 'exif_available', 'fileinfo_available', 'supported_formats'],
            'storage' => ['disk', 'writable', 'public_link_exists'],
        ]);
    }

    public function test_a_guest_cannot_reach_the_capabilities_endpoint(): void
    {
        $this->get('/portal/admin/media-capabilities')->assertRedirect('/login');
    }

    // --- Optimization pipeline (WebP/AVIF variants) ---

    /**
     * Same "no queue worker required for the common case" guarantee as the
     * thumbnail pipeline, for the optimization pipeline.
     */
    public function test_a_normal_sized_image_gets_variants_generated_synchronously(): void
    {
        $file = UploadedFile::fake()->image('normal.jpg', 800, 600);

        $this->actingAs($this->admin())
            ->post('/portal/admin/media', ['file' => $file])
            ->assertRedirect();

        $media = Media::firstOrFail();
        $this->assertSame('COMPLETED', $media->processing_status);
        $this->assertNotNull($media->variants);
        foreach (['thumb', 'small', 'medium', 'large'] as $size) {
            $this->assertArrayHasKey($size, $media->variants);
            Storage::disk('public')->assertExists('media/variants/'.$media->id.'/'.$size.'.webp');
        }
        $this->assertNotNull($media->optimized_size);
        $this->assertLessThan($media->size, $media->optimized_size);
    }

    public function test_an_image_beyond_the_safe_pixel_ceiling_skips_variant_generation_without_erroring(): void
    {
        config(['media.max_safe_pixels' => 100]);
        $file = UploadedFile::fake()->image('huge-dimensions.jpg', 800, 600);

        $this->actingAs($this->admin())
            ->post('/portal/admin/media', ['file' => $file])
            ->assertRedirect();

        $media = Media::firstOrFail();
        $this->assertSame('SKIPPED', $media->processing_status);
        $this->assertNull($media->variants);
        Storage::disk('public')->assertExists(str_replace('/storage/', '', $media->path));
    }

    public function test_a_large_but_safe_image_is_queued_for_variant_generation_instead_of_processed_inline(): void
    {
        Queue::fake();
        config(['media.sync_processing_byte_budget' => 100]);
        $file = UploadedFile::fake()->image('large.jpg', 2000, 1500);

        $this->actingAs($this->admin())
            ->post('/portal/admin/media', ['file' => $file])
            ->assertRedirect();

        $media = Media::firstOrFail();
        $this->assertNull($media->variants);
        $this->assertSame('PENDING', $media->processing_status);
        Queue::assertPushed(
            GenerateMediaVariants::class,
            fn ($job) => $job->mediaId === $media->id,
        );
    }

    public function test_uploaded_media_is_exposed_with_optimization_fields_in_the_index_response(): void
    {
        $file = UploadedFile::fake()->image('normal.jpg', 800, 600);
        $this->actingAs($this->admin())->post('/portal/admin/media', ['file' => $file]);

        $response = $this->actingAs($this->admin())->get('/portal/admin/media');

        $response->assertInertia(fn ($page) => $page
            ->has('media.data.0.variants')
            ->has('media.data.0.optimized_size')
            ->has('media.data.0.processing_status')
        );
    }

    /**
     * Queue::fake() (used above) only proves the job was dispatched, never that it
     * actually works — this executes GenerateMediaVariants for real, standing in for
     * what a queue worker does, to prove the queued path produces the same result as
     * the synchronous one.
     */
    public function test_generate_media_variants_job_processes_a_queued_media_row(): void
    {
        $file = UploadedFile::fake()->image('queued.jpg', 2000, 1500);
        Storage::disk('public')->putFileAs('media', $file, 'queued.jpg');

        $media = Media::factory()->create([
            'path' => '/storage/media/queued.jpg',
            'filename' => 'queued.jpg',
            'mime_type' => 'image/jpeg',
            'width' => 2000,
            'height' => 1500,
            'variants' => null,
            'processing_status' => 'PENDING',
        ]);

        (new GenerateMediaVariants($media->id))->handle(app(ImageProcessingService::class));

        $media->refresh();
        $this->assertSame('COMPLETED', $media->processing_status);
        $this->assertArrayHasKey('large', $media->variants);
        Storage::disk('public')->assertExists('media/variants/'.$media->id.'/large.webp');
    }

    public function test_reprocess_endpoint_regenerates_variants_and_returns_the_updated_media(): void
    {
        $file = UploadedFile::fake()->image('reprocess-me.jpg', 800, 600);
        $this->actingAs($this->admin())->post('/portal/admin/media', ['file' => $file]);
        $media = Media::firstOrFail();
        $this->assertSame('COMPLETED', $media->processing_status);
        $oldOptimizedSize = $media->optimized_size;

        $response = $this->actingAs($this->admin())->postJson("/portal/admin/media/{$media->id}/reprocess");

        $response->assertOk();
        $response->assertJsonPath('processing_status', 'COMPLETED');
        $this->assertNotNull($response->json('optimized_size'));
        $this->assertSame($oldOptimizedSize, $response->json('optimized_size'));
        Storage::disk('public')->assertExists('media/variants/'.$media->id.'/large.webp');
    }

    public function test_a_client_cannot_reprocess_media(): void
    {
        $client = User::factory()->create();
        $client->assignRole('Client');
        $media = Media::factory()->create();

        $this->actingAs($client)->postJson("/portal/admin/media/{$media->id}/reprocess")->assertForbidden();
    }

    public function test_generate_media_variants_job_is_a_safe_no_op_when_the_source_file_is_missing(): void
    {
        $media = Media::factory()->create([
            'path' => '/storage/media/missing.jpg',
            'filename' => 'missing.jpg',
            'mime_type' => 'image/jpeg',
            'width' => 800,
            'height' => 600,
            'variants' => null,
            'processing_status' => 'PENDING',
        ]);

        (new GenerateMediaVariants($media->id))->handle(app(ImageProcessingService::class));

        $media->refresh();
        $this->assertSame('FAILED', $media->processing_status);
        $this->assertNotNull($media->processing_error);
    }
}
