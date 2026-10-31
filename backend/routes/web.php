<?php

use App\Http\Controllers\Public\DynamicPageController;
use App\Http\Controllers\Public\ManifestController;
use Illuminate\Support\Facades\Route;

/*
 * NexxBuild headless mode (config/cms.php): only authentication and the admin portal exist. The public
 * website is the Next.js frontend and reads content through routes/api.php. Nothing of KMD's public
 * marketing site, shop, installer or page catch-all is registered, so none of it can be reached.
 */
if (config('cms.headless')) {
    require __DIR__.'/auth.php';
    require __DIR__.'/portal.php';
    require __DIR__.'/forms.php';

    Route::redirect('/', '/login')->name('home');

    // The admin page layout links to the web app manifest. It is built from the site settings, so it
    // carries the NexxBuild name and icons, not KMD's.
    Route::get('/manifest.webmanifest', ManifestController::class)->name('manifest');

    return;
}

require __DIR__.'/install.php';
require __DIR__.'/public.php';
require __DIR__.'/auth.php';
require __DIR__.'/portal.php';
require __DIR__.'/commerce.php';

// M17 — the Page CMS catch-all. MUST stay the very last route registered
// in the whole app: every route file above declares literal paths
// (/about, /blog, /portal, /login, ...) and Laravel matches in
// registration order, so this single-segment wildcard only ever catches a
// slug nothing else claimed. App\Support\Pages\ReservedSlugs is a second,
// explicit line of defense at admin save-time — this ordering is the
// real one.
// Character class matches StorePageRequest/UpdatePageRequest's
// `alpha_dash` rule exactly (letters, numbers, dashes, underscores) — a
// mismatch here would let a page save with a slug this route could never
// actually match, making it permanently unreachable.
Route::get('/{slug}', [DynamicPageController::class, 'show'])
    ->where('slug', '[a-zA-Z0-9_-]+')
    ->name('page.show');
