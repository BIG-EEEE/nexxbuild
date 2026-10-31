<?php

namespace Tests\Feature\Api;

use App\Models\Media;
use App\Models\Project;
use App\Models\ProjectMedia;
use App\Models\SiteSetting;
use App\Models\Technology;
use App\Support\Import\MediaImporter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** The admin owns every picture: the website's files are imported into the media library and relinked. */
class MediaImportTest extends TestCase
{
    use RefreshDatabase;

    private string $source;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');

        $this->source = sys_get_temp_dir().'/nx-public-'.bin2hex(random_bytes(4));
        foreach (['work', 'tech/color', 'icons', 'brand', 'm1/assets/3d', 'm1', 'fonts'] as $dir) {
            File::makeDirectory($this->source.'/'.$dir, 0777, true, true);
        }
        $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAIAAAADCAYAAAC56t6BAAAAEUlEQVR4nGP8z8Dwn4EIAAA9CgEC0iEX1AAAAABJRU5ErkJggg==');
        File::put($this->source.'/work/shop-home.png', $png);
        File::put($this->source.'/m1/assets/3d/rocket.png', $png);
        File::put($this->source.'/tech/color/php.svg', '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24"></svg>');
        File::put($this->source.'/icons/sprite.svg', '<svg></svg>');
        File::put($this->source.'/icons/bolt.svg', '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16"></svg>');
        File::put($this->source.'/m1/index.html', '<html></html>');
        File::put($this->source.'/fonts/x.svg', '<svg></svg>');
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->source);
        parent::tearDown();
    }

    public function test_files_are_copied_recorded_and_the_interface_sprite_is_left_out(): void
    {
        (new MediaImporter($this->source))->import();

        $paths = Media::query()->pluck('path')->all();
        sort($paths);
        $this->assertSame([
            '/storage/media/homepage/3d/rocket.png',
            '/storage/media/icons/bolt.svg',
            '/storage/media/tech/color/php.svg',
            '/storage/media/work/shop-home.png',
        ], $paths);

        Storage::disk('public')->assertExists('media/work/shop-home.png');
        Storage::disk('public')->assertMissing('media/icons/sprite.svg');

        $work = Media::query()->where('path', '/storage/media/work/shop-home.png')->firstOrFail();
        $this->assertSame([2, 3], [$work->width, $work->height]);
        $this->assertSame('image/png', $work->mime_type);
        $this->assertSame('Shop home', $work->alt_text);

        $svg = Media::query()->where('path', '/storage/media/tech/color/php.svg')->firstOrFail();
        $this->assertSame([24, 24], [$svg->width, $svg->height]);
        $this->assertSame('Php logo', $svg->alt_text);
        $this->assertSame([16, 16], [Media::query()->where('path', '/storage/media/icons/bolt.svg')->value('width'), Media::query()->where('path', '/storage/media/icons/bolt.svg')->value('height')]);
    }

    public function test_content_is_relinked_and_the_api_serves_library_urls_on_the_cms_origin(): void
    {
        config(['app.url' => 'https://admin.example.org']);
        Technology::factory()->create(['slug' => 'php', 'name' => 'PHP', 'logo_path' => '/tech/color/php.svg', 'is_active' => true]);
        $project = Project::factory()->published()->create([
            'permission_recorded_at' => now()->subHour(), 'featured_image' => '/work/shop-home.png',
            'cover_alt' => 'Home of the shop', 'cover_width' => 2, 'cover_height' => 3, 'category_label' => 'Website',
        ]);
        ProjectMedia::query()->create(['project_id' => $project->id, 'path' => '/work/shop-home.png', 'type' => 'screenshot', 'alt_text' => 'The shop home', 'order' => 0, 'width' => 2, 'height' => 3]);

        (new MediaImporter($this->source))->import();

        $this->assertSame('/storage/media/tech/color/php.svg', Technology::query()->first()->logo_path);
        $this->assertSame('/storage/media/work/shop-home.png', $project->fresh()->featured_image);
        $this->assertSame('/storage/media/work/shop-home.png', ProjectMedia::query()->first()->path);
        // Alt text the content already had is kept for the library record.
        $this->assertSame('The shop home', Media::query()->where('path', '/storage/media/work/shop-home.png')->value('alt_text'));

        $this->getJson('/api/v1/technologies')->assertOk()
            ->assertJsonPath('data.0.logo', 'https://admin.example.org/storage/media/tech/color/php.svg');
        $this->getJson('/api/v1/projects/'.$project->slug)->assertOk()
            ->assertJsonPath('data.cover.url', 'https://admin.example.org/storage/media/work/shop-home.png');
    }

    public function test_importing_twice_changes_nothing_and_resolve_only_rewrites_imported_files(): void
    {
        $importer = new MediaImporter($this->source);
        $importer->import();
        (new MediaImporter($this->source))->import();

        $this->assertSame(4, Media::query()->count());
        $this->assertSame('/storage/media/work/shop-home.png', MediaImporter::resolve('/work/shop-home.png'));
        $this->assertSame('/work/not-imported.webp', MediaImporter::resolve('/work/not-imported.webp'));
        $this->assertSame('https://example.org/a.png', MediaImporter::resolve('https://example.org/a.png'));
        $this->assertNull(MediaImporter::libraryPath('/work/../../etc/passwd'));
    }

    public function test_the_site_brand_pictures_are_set_once_and_served_by_the_site_endpoint(): void
    {
        config(['app.url' => 'https://admin.example.org']);
        $svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 10 10"></svg>';
        foreach (['nexxbuild-horizontal-compact-light', 'nexxbuild-horizontal-compact-dark', 'nexxbuild-icon', 'nexxbuild-icon-onink', 'favicon'] as $name) {
            File::put($this->source.'/brand/'.$name.'.svg', $svg);
        }
        File::makeDirectory($this->source.'/og', 0777, true, true);
        File::put($this->source.'/og/og-image-1200x630.png', base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAIAAAADCAYAAAC56t6BAAAAEUlEQVR4nGP8z8Dwn4EIAAA9CgEC0iEX1AAAAABJRU5ErkJggg=='));

        (new MediaImporter($this->source))->import();

        // The default social image is served with its size and alt text, so the website can describe it.
        $this->getJson('/api/v1/site')->assertOk()
            ->assertJsonPath('data.seoDefaults.ogImage', 'https://admin.example.org/storage/media/og/og-image-1200x630.png')
            ->assertJsonPath('data.seoDefaults.ogImageWidth', 2)
            ->assertJsonPath('data.seoDefaults.ogImageHeight', 3)
            ->assertJsonPath('data.seoDefaults.ogImageAlt', 'NexxBuild social sharing image');

        $this->getJson('/api/v1/site')->assertOk()
            ->assertJsonPath('data.logo.light', 'https://admin.example.org/storage/media/brand/nexxbuild-horizontal-compact-light.svg')
            ->assertJsonPath('data.logo.dark', 'https://admin.example.org/storage/media/brand/nexxbuild-horizontal-compact-dark.svg')
            ->assertJsonPath('data.logo.mark', 'https://admin.example.org/storage/media/brand/nexxbuild-icon.svg')
            ->assertJsonPath('data.logo.darkMark', 'https://admin.example.org/storage/media/brand/nexxbuild-icon-onink.svg')
            ->assertJsonPath('data.favicon', 'https://admin.example.org/storage/media/brand/favicon.svg');

        // An editor's choice in the admin survives a re-import.
        SiteSetting::query()->first()->update(['mark_path' => '/storage/media/chosen.svg']);
        (new MediaImporter($this->source))->import();
        $this->assertSame('/storage/media/chosen.svg', SiteSetting::query()->first()->mark_path);
    }
}
