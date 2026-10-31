<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Serves the public disk directly when public/storage isn't a working
 * symlink — some hosts disable PHP's symlink() outright (confirmed live:
 * Hostinger, one domain on this very account, not another on the same
 * account), so `php artisan storage:link` can fail the identical way the
 * installer's own automatic attempt does. This route only ever gets hit
 * in that case: public/.htaccess's `RewriteCond %{REQUEST_FILENAME} !-f`
 * means Apache serves a working symlink's target directly and never
 * routes here at all — this is a fallback, never the primary path, and
 * costs nothing on a host where symlinks work normally.
 */
class StorageFallbackController extends Controller
{
    public function show(string $path): StreamedResponse|Response
    {
        // Same traversal guard Storage::disk()->path() would apply
        // internally anyway — explicit here because this is a public,
        // unauthenticated route reading from a route parameter.
        if (str_contains($path, '..')) {
            abort(404);
        }

        $disk = Storage::disk('public');

        if (! $disk->exists($path)) {
            abort(404);
        }

        return $disk->response($path, null, [
            'Cache-Control' => 'public, max-age=31536000, immutable',
        ]);
    }
}
