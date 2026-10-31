<?php

namespace App\Http\Controllers\Portal\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreMediaRequest;
use App\Http\Requests\Admin\UpdateMediaRequest;
use App\Jobs\GenerateMediaThumbnail;
use App\Jobs\GenerateMediaVariants;
use App\Models\MarqueeImage;
use App\Models\Media;
use App\Models\Project;
use App\Models\ProjectMedia;
use App\Models\Service;
use App\Models\Testimonial;
use App\Services\Media\ImageProcessingService;
use App\Services\Media\MediaCapabilityService;
use App\Services\Media\MediaVariantStorage;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;
use Throwable;

class MediaController extends Controller
{
    public function index(Request $request, MediaCapabilityService $capabilities): Response
    {
        $this->authorize('viewAny', Media::class);

        $media = $this->query($request)->paginate(24)->withQueryString();

        return Inertia::render('Portal/Admin/Media/Index', [
            'media' => $this->withUsage($media),
            'filters' => $request->only(['search', 'type', 'sort']),
            'capabilities' => $capabilities->report(),
        ]);
    }

    /**
     * JSON capability report for the frontend upload queue to pre-flight
     * validate against before sending a file that the server would only
     * reject after the fact — used by both the Media Library page and the
     * MediaPicker modal (which mounts on other admin pages and has no
     * Inertia props of its own to read this from).
     */
    public function capabilities(MediaCapabilityService $capabilities): JsonResponse
    {
        $this->authorize('viewAny', Media::class);

        return response()->json($capabilities->report());
    }

    /**
     * JSON twin of index() for the MediaPicker component — the picker is
     * mounted inside whatever admin page is already open (Projects,
     * Services, Homepage settings...), so it fetches its own data rather
     * than navigating there via Inertia (M6 §3).
     */
    public function picker(Request $request): JsonResponse
    {
        $this->authorize('viewAny', Media::class);

        $media = $this->query($request)->paginate(24)->withQueryString();

        return response()->json($this->withUsage($media));
    }

    public function store(StoreMediaRequest $request): RedirectResponse
    {
        $this->createFromUpload($request);

        return back()->with('success', 'Media uploaded.');
    }

    /**
     * JSON twin of store() for the "Upload new" flow inside the picker
     * modal — same validation, same storage logic, just a JSON response
     * instead of an Inertia redirect.
     */
    public function pickerUpload(StoreMediaRequest $request): JsonResponse
    {
        return response()->json($this->createFromUpload($request));
    }

    public function update(UpdateMediaRequest $request, Media $medium): RedirectResponse
    {
        $medium->update($request->validated());

        return back()->with('success', 'Media updated.');
    }

    public function destroy(Media $medium): RedirectResponse
    {
        $this->authorize('delete', $medium);

        if (in_array($medium->path, $this->usedPaths([$medium->path]), true)) {
            return back()->with('error', 'This image is currently used elsewhere on the site — remove it there first.');
        }

        Storage::disk($medium->disk)->delete(str_replace('/storage/', '', $medium->path));
        if ($medium->thumbnail_path) {
            Storage::disk($medium->disk)->delete(str_replace('/storage/', '', $medium->thumbnail_path));
        }
        $medium->delete();

        return back()->with('success', 'Media deleted.');
    }

    /**
     * @return Builder<Media>
     */
    private function query(Request $request): Builder
    {
        return Media::query()
            ->search($request->string('search')->value() ?: null)
            ->ofType($request->string('type')->value() ?: null)
            ->when($request->string('sort')->value(), function ($query, $sort) {
                match ($sort) {
                    'name' => $query->orderBy('original_filename'),
                    'size' => $query->orderByDesc('size'),
                    default => $query->orderByDesc('created_at'),
                };
            }, fn ($query) => $query->orderByDesc('created_at'));
    }

    /**
     * @param  LengthAwarePaginator<int, Media>  $media
     * @return array<string, mixed>
     */
    private function withUsage(LengthAwarePaginator $media): array
    {
        $usedPaths = $this->usedPaths($media->pluck('path')->all());

        return $media->through(fn (Media $item) => [
            ...$item->toArray(),
            'in_use' => in_array($item->path, $usedPaths, true),
        ])->toArray();
    }

    /**
     * The only extensions StoreMediaRequest's `mimetypes:` rule allows —
     * keyed by the sniffed MIME type, never the client-supplied filename.
     * A stored extension trusted from `getClientOriginalExtension()` would
     * let an attacker upload a polyglot (valid image header + appended
     * PHP) as `shell.php` and have it land, executable, on the public
     * disk (M16 security audit — real finding, not hypothetical).
     */
    private const SAFE_EXTENSIONS = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
        'image/svg+xml' => 'svg',
        'application/pdf' => 'pdf',
    ];

    /**
     * The only mime types getimagesize()/GD ever attempt to touch — PDFs
     * and SVGs are stored as-is with no raster dimension probing or
     * thumbnail generation (SVG scales natively at any size; a PDF's
     * "dimensions" aren't a single meaningful pair of pixels).
     */
    private const RASTER_MIME_TYPES = ['image/jpeg', 'image/png', 'image/webp'];

    private function createFromUpload(StoreMediaRequest $request): Media
    {
        $file = $request->file('file');
        $mimeType = $file->getMimeType();
        $extension = self::SAFE_EXTENSIONS[$mimeType] ?? abort(422, 'Unsupported file type.');
        $filename = Str::uuid()->toString().'.'.$extension;

        $path = $file->storeAs('media', $filename, 'public');

        $dimensions = null;
        if (in_array($mimeType, self::RASTER_MIME_TYPES, true)) {
            // Header-only read, not a full decode — safe regardless of the
            // image's dimensions or file size.
            $dimensions = @getimagesize($file->getRealPath());
        }

        try {
            $media = Media::create([
                'disk' => 'public',
                // Root-relative, matching every other image path column in
                // this app (e.g. "/images/..."), not Storage::url()'s
                // full-origin URL — public rendering never needs to know which
                // disk backed it.
                'path' => '/storage/'.$path,
                'filename' => $filename,
                'original_filename' => $file->getClientOriginalName(),
                'mime_type' => $mimeType,
                'size' => $file->getSize(),
                'width' => $dimensions[0] ?? null,
                'height' => $dimensions[1] ?? null,
                'alt_text' => $request->input('alt_text'),
                'title' => $request->input('title'),
                'caption' => $request->input('caption'),
                'description' => $request->input('description'),
                'uploaded_by' => $request->user()->id,
                // PENDING only for a fresh upload with real dimensions — the DB-level
                // default (COMPLETED) is for backfilling pre-existing rows on migrate,
                // never auto-enqueued as a side effect of this insert.
                'processing_status' => ($dimensions !== false && $dimensions !== null) ? 'PENDING' : 'SKIPPED',
            ]);
        } catch (Throwable $e) {
            // Never leave an orphaned file on disk with no matching DB row.
            Storage::disk('public')->delete($path);
            throw $e;
        }

        if ($dimensions !== false && $dimensions !== null) {
            $this->generateThumbnailFor($media);
            $this->generateVariantsFor($media);
        }

        return $media;
    }

    /**
     * Decides sync vs. queued vs. skipped per ImageProcessingService's
     * pixel/byte thresholds — never lets thumbnail generation fail the
     * upload itself (the original is always usable on its own).
     */
    private function generateThumbnailFor(Media $media): void
    {
        $processor = app(ImageProcessingService::class);

        if (! $processor->isSafeToProcess($media->width, $media->height)) {
            return;
        }

        if (! $processor->shouldProcessSynchronously($media->width, $media->height)) {
            GenerateMediaThumbnail::dispatch($media->id);

            return;
        }

        try {
            $result = $processor->generateThumbnail(
                Storage::disk($media->disk)->path('media/'.$media->filename),
                $media->mime_type,
                $media->width,
                $media->height,
            );
        } catch (Throwable $e) {
            Log::warning('Media thumbnail generation failed', ['media_id' => $media->id, 'error' => $e->getMessage()]);

            return;
        }

        if ($result === null) {
            return;
        }

        $thumbRelativePath = 'media/thumbs/thumb_'.pathinfo($media->filename, PATHINFO_FILENAME).'.'.$result['extension'];
        Storage::disk($media->disk)->put($thumbRelativePath, $result['binary']);
        $media->update(['thumbnail_path' => '/storage/'.$thumbRelativePath]);
    }

    /**
     * The optimization-pipeline counterpart to generateThumbnailFor() above — same
     * sync-vs-queued-vs-skipped decision, same "never fail the upload itself" guarantee.
     */
    private function generateVariantsFor(Media $media): void
    {
        $processor = app(ImageProcessingService::class);

        if (! $processor->isSafeToProcess($media->width, $media->height)) {
            $media->update(['processing_status' => 'SKIPPED']);

            return;
        }

        if (! $processor->shouldProcessSynchronously($media->width, $media->height)) {
            GenerateMediaVariants::dispatch($media->id);

            return;
        }

        $this->processVariantsNow($media, $processor);
    }

    /**
     * The actual GD work, shared by generateVariantsFor()'s synchronous branch above and
     * reprocess() below — reprocess always runs this immediately regardless of the size
     * threshold: it's a deliberate, single-item admin action the admin is waiting on, not
     * a background upload, so it deserves an immediate result rather than being silently
     * queued.
     */
    private function processVariantsNow(Media $media, ImageProcessingService $processor): void
    {
        try {
            $result = $processor->generateVariants(
                Storage::disk($media->disk)->path('media/'.$media->filename),
                $media->mime_type,
                $media->width,
                $media->height,
            );
        } catch (Throwable $e) {
            Log::warning('Media variant generation failed', ['media_id' => $media->id, 'error' => $e->getMessage()]);
            $media->update(['processing_status' => 'FAILED', 'processing_error' => $e->getMessage()]);

            return;
        }

        if ($result === null) {
            $media->update(['processing_status' => 'SKIPPED']);

            return;
        }

        $stored = MediaVariantStorage::persist(Storage::disk($media->disk), $media, $result['variants']);

        $media->update([
            'variants' => $stored,
            'optimized_size' => $result['optimizedSize'],
            'processing_status' => 'COMPLETED',
            'processing_error' => null,
        ]);
    }

    /**
     * Explicit admin "Reprocess" action — clears any existing variant files first (in case
     * this is a retry after a FAILED/SKIPPED result, or the admin just wants a fresh pass),
     * then always processes synchronously so the admin sees the real outcome immediately.
     */
    public function reprocess(Media $medium): JsonResponse
    {
        $this->authorize('update', $medium);

        if ($medium->variants) {
            Storage::disk($medium->disk)->deleteDirectory("media/variants/{$medium->id}");
        }

        $medium->update([
            'variants' => null,
            'optimized_size' => null,
            'processing_status' => 'PENDING',
            'processing_error' => null,
        ]);

        $processor = app(ImageProcessingService::class);

        if (! $processor->isSafeToProcess($medium->width, $medium->height)) {
            $medium->update(['processing_status' => 'SKIPPED']);
        } else {
            $this->processVariantsNow($medium, $processor);
        }

        return response()->json($medium->fresh());
    }

    /**
     * Cross-references candidate paths against every place a plain image
     * path is still stored directly (M6 §4/§5 kept these columns as
     * strings rather than FKs to avoid a destructive migration) — one
     * query per table, never per media row, so this stays cheap even with
     * a large library (M6 §24).
     *
     * @param  array<int, string>  $paths
     * @return array<int, string>
     */
    private function usedPaths(array $paths): array
    {
        if ($paths === []) {
            return [];
        }

        $used = [];
        $used = [...$used, ...Project::query()->whereIn('featured_image', $paths)->pluck('featured_image')->all()];
        $used = [...$used, ...Service::query()->whereIn('featured_image', $paths)->pluck('featured_image')->all()];
        $used = [...$used, ...ProjectMedia::query()->whereIn('path', $paths)->pluck('path')->all()];
        $used = [...$used, ...MarqueeImage::query()->whereIn('path', $paths)->pluck('path')->all()];
        $used = [...$used, ...Testimonial::query()->whereIn('avatar', $paths)->pluck('avatar')->all()];

        return array_values(array_unique($used));
    }
}
