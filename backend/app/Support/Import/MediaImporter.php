<?php

namespace App\Support\Import;

use App\Models\Media;
use App\Models\Project;
use App\Models\ProjectMedia;
use App\Models\SeoMeta;
use App\Models\Service;
use App\Models\SiteSetting;
use App\Models\Technology;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use InvalidArgumentException;
use SplFileInfo;

/**
 * Moves every image and icon the website ships with (frontend/public) into the CMS media library, so
 * the admin owns them and the website only displays what the API returns.
 *
 * Each file is copied to the public disk under media/<folder>/..., recorded in the media library with
 * its size and alt text, and every content field that pointed at the old website path (a technology
 * logo, a project cover or screenshot, the site logo...) is rewritten to the library path. Re-runnable.
 *
 * Interface icons (the inline sprite) and fonts are code, not content, and are not imported.
 */
final class MediaImporter
{
    /** Old website path prefix => media library folder. First match wins. */
    private const FOLDERS = [
        '/work/' => 'work',
        '/tech/' => 'tech',
        '/3d/icons/' => '3d',
        '/icons/' => 'icons',
        '/brand/' => 'brand',
        '/og/' => 'og',
        '/m1/assets/' => 'homepage',
    ];

    /** Root files of frontend/public that belong to the brand. */
    private const ROOT_FILES = ['icon-192.png', 'icon-512.png'];

    private const MIME = [
        'webp' => 'image/webp', 'png' => 'image/png', 'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg',
        'svg' => 'image/svg+xml',
    ];

    /** @var array<string, int> */
    private array $counts = [];

    /** @var list<string> */
    private array $warnings = [];

    public function __construct(private readonly string $source)
    {
        if (! is_dir($source)) {
            throw new InvalidArgumentException("Source folder not found: {$source}");
        }
    }

    /** The library path an old website path is imported to, or null when it is not an importable file. */
    public static function libraryPath(string $old): ?string
    {
        $old = '/'.ltrim($old, '/');

        if (in_array(ltrim($old, '/'), self::ROOT_FILES, true)) {
            return '/storage/media/brand'.$old;
        }
        foreach (self::FOLDERS as $prefix => $folder) {
            if (str_starts_with($old, $prefix)) {
                $rest = substr($old, strlen($prefix));

                return $rest === '' || str_contains($rest, '..') ? null : "/storage/media/{$folder}/{$rest}";
            }
        }

        return null;
    }

    /**
     * Content importers call this: a website path becomes its library path once that file is in the
     * media library, so re-importing content never points the CMS back at the website's own copy.
     */
    public static function resolve(?string $path): ?string
    {
        if ($path === null || $path === '') {
            return $path;
        }
        $library = self::libraryPath($path);

        return $library !== null && Media::query()->where('path', $library)->exists() ? $library : $path;
    }

    /**
     * @return array{counts: array<string, int>, warnings: list<string>}
     */
    public function import(): array
    {
        $map = [];

        foreach ($this->files() as $old => $file) {
            $new = self::libraryPath($old);
            if ($new === null) {
                continue;
            }
            $this->store($old, $new, $file);
            $map[$old] = $new;
        }

        DB::transaction(function () use ($map): void {
            $this->relink($map);
            $this->siteBrand();
        });

        return ['counts' => $this->counts, 'warnings' => $this->warnings];
    }

    /** @return array<string, SplFileInfo> old website path => file */
    private function files(): array
    {
        $found = [];
        $root = rtrim(str_replace('\\', '/', realpath($this->source) ?: $this->source), '/');

        $iterator = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($root, \FilesystemIterator::SKIP_DOTS));
        foreach ($iterator as $file) {
            /** @var SplFileInfo $file */
            if (! $file->isFile()) {
                continue;
            }
            $ext = strtolower($file->getExtension());
            $rel = ltrim(substr(str_replace('\\', '/', $file->getPathname()), strlen($root)), '/');

            // Never import the interface sprite, fonts, scripts, markup or licence text.
            if (! isset(self::MIME[$ext]) || $rel === 'icons/sprite.svg' || str_contains($rel, 'fonts') || str_contains($rel, 'vendor/')) {
                continue;
            }
            // Homepage: only its pictures (m1/assets), not the page itself.
            if (str_starts_with($rel, 'm1/') && ! str_starts_with($rel, 'm1/assets/')) {
                continue;
            }
            $found['/'.$rel] = $file;
        }
        ksort($found);

        return $found;
    }

    private function store(string $old, string $new, SplFileInfo $file): void
    {
        $relative = ltrim(substr($new, strlen('/storage/')), '/');
        $contents = (string) file_get_contents($file->getPathname());
        $disk = Storage::disk('public');

        if (! $disk->exists($relative) || $disk->get($relative) !== $contents) {
            $disk->put($relative, $contents);
        }

        [$width, $height] = $this->dimensions($file, $contents);
        $ext = strtolower($file->getExtension());

        $media = Media::query()->firstOrNew(['path' => $new]);
        $created = ! $media->exists;
        $media->fill([
            'disk' => 'public',
            'filename' => basename($new),
            'original_filename' => basename($old),
            'mime_type' => self::MIME[$ext],
            'size' => strlen($contents),
            'width' => $width,
            'height' => $height,
            'processing_status' => 'SKIPPED',
        ]);
        if ($created || ! $media->alt_text) {
            $media->alt_text = $this->altFor($old);
        }
        if ($created || ! $media->title) {
            $media->title = $this->titleFor($old);
        }
        $media->save();

        $this->bump($created ? 'files added to the media library' : 'files already in the library (refreshed)');
    }

    /** @return array{0: int|null, 1: int|null} */
    private function dimensions(SplFileInfo $file, string $contents): array
    {
        if (strtolower($file->getExtension()) !== 'svg') {
            $info = @getimagesizefromstring($contents);

            return $info ? [(int) $info[0], (int) $info[1]] : [null, null];
        }

        if (preg_match('/viewBox\s*=\s*"\s*[-\d.]+[ ,]+[-\d.]+[ ,]+([\d.]+)[ ,]+([\d.]+)\s*"/i', $contents, $m)) {
            return [(int) round((float) $m[1]), (int) round((float) $m[2])];
        }
        if (preg_match('/<svg[^>]*\swidth\s*=\s*"([\d.]+)(?:px)?"[^>]*\sheight\s*=\s*"([\d.]+)(?:px)?"/i', $contents, $m)) {
            return [(int) round((float) $m[1]), (int) round((float) $m[2])];
        }

        return [null, null];
    }

    /** Alt text: what the content already says about this file, else a plain description of it. */
    private function altFor(string $old): string
    {
        $alt = ProjectMedia::query()->where('path', $old)->value('alt_text')
            ?? Project::query()->where('featured_image', $old)->value('cover_alt');
        if ($alt) {
            return (string) $alt;
        }

        $name = $this->titleFor($old);
        $folder = explode('/', ltrim($old, '/'))[0];

        return match (true) {
            $folder === 'tech' => $name.' logo',
            $folder === '3d' => $name.' icon',
            $folder === 'icons' => $name.' icon',
            $folder === 'brand' => str_contains($old, 'nexxbuild') || str_contains($old, 'favicon') ? 'NexxBuild '.strtolower($name) : $name,
            $folder === 'og' => 'NexxBuild social sharing image',
            default => $name,
        };
    }

    private function titleFor(string $old): string
    {
        $base = pathinfo($old, PATHINFO_FILENAME);
        $base = preg_replace('/(?<=[a-z])(?=[A-Z])/', ' ', $base) ?? $base;

        return ucfirst(trim((string) preg_replace('/[-_]+/', ' ', $base)));
    }

    /** @param  array<string, string>  $map old website path => library path */
    private function relink(array $map): void
    {
        $rewrite = function (string $table, string $column) use ($map): void {
            foreach ($map as $old => $new) {
                $n = DB::table($table)->where($column, $old)->update([$column => $new]);
                if ($n > 0) {
                    $this->counts["{$table}.{$column} relinked"] = ($this->counts["{$table}.{$column} relinked"] ?? 0) + $n;
                }
            }
        };

        $rewrite((new Technology)->getTable(), 'logo_path');
        $rewrite((new Service)->getTable(), 'icon');
        $rewrite((new Service)->getTable(), 'featured_image');
        $rewrite((new Project)->getTable(), 'featured_image');
        $rewrite((new ProjectMedia)->getTable(), 'path');
        $rewrite((new SeoMeta)->getTable(), 'og_image');
        foreach (['logo_path', 'dark_logo_path', 'favicon_path', 'seo_default_og_image'] as $column) {
            $rewrite((new SiteSetting)->getTable(), $column);
        }
    }

    /** The brand pictures the website shows, set once from the imported files; later edits in the admin are kept. */
    private function siteBrand(): void
    {
        $defaults = [
            'logo_path' => '/brand/nexxbuild-horizontal-compact-light.svg',
            'dark_logo_path' => '/brand/nexxbuild-horizontal-compact-dark.svg',
            'mark_path' => '/brand/nexxbuild-icon.svg',
            'dark_mark_path' => '/brand/nexxbuild-icon-onink.svg',
            'favicon_path' => '/brand/favicon.svg',
            'seo_default_og_image' => '/og/og-image-1200x630.png',
        ];

        $settings = SiteSetting::current();
        foreach ($defaults as $column => $old) {
            $library = self::libraryPath($old);
            if (blank($settings->{$column}) && $library !== null && Media::query()->where('path', $library)->exists()) {
                $settings->{$column} = $library;
                $this->bump('site brand pictures set');
            }
        }
        $settings->save();
    }

    private function bump(string $what): void
    {
        $this->counts[$what] = ($this->counts[$what] ?? 0) + 1;
    }
}
