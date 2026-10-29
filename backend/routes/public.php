<?php

use App\Http\Controllers\Public\BlogController;
use App\Http\Controllers\Public\BlogFeedController;
use App\Http\Controllers\Public\ContactController;
use App\Http\Controllers\Public\FormSubmissionController;
use App\Http\Controllers\Public\LlmsController;
use App\Http\Controllers\Public\ManifestController;
use App\Http\Controllers\Public\PageController;
use App\Http\Controllers\Public\RobotsController;
use App\Http\Controllers\Public\SearchController;
use App\Http\Controllers\Public\SitemapController;
use App\Http\Controllers\Public\StatusController;
use App\Http\Controllers\Public\StorageFallbackController;
use Illuminate\Support\Facades\Route;

Route::get('/', [PageController::class, 'home'])->name('home');
Route::get('/about', [PageController::class, 'about'])->name('about');
Route::get('/services', [PageController::class, 'services'])->name('services');
Route::get('/services/{slug}', [PageController::class, 'serviceShow'])->name('services.show');
Route::get('/work', [PageController::class, 'work'])->name('work');
Route::get('/work/{slug}', [PageController::class, 'workShow'])->name('work.show');
Route::get('/pricing', [PageController::class, 'pricing'])->name('pricing');

// The M13 blog. Literal segments (category/tag/author/feed) are declared
// ahead of the `/blog/{slug}` wildcard so a post is never shadowed by
// them, same convention used for `orders-export` etc elsewhere.
Route::get('/blog', [BlogController::class, 'index'])->name('blog');
Route::get('/blog/feed', BlogFeedController::class)->name('blog.feed');
Route::get('/blog/category/{slug}', [BlogController::class, 'category'])->name('blog.category');
Route::get('/blog/tag/{slug}', [BlogController::class, 'tag'])->name('blog.tag');
Route::get('/blog/author/{slug}', [BlogController::class, 'author'])->name('blog.author');
Route::get('/blog/{slug}', [BlogController::class, 'show'])->name('blog.show');

Route::get('/sitemap.xml', SitemapController::class)->name('sitemap');
Route::get('/robots.txt', RobotsController::class)->name('robots');
Route::get('/llms.txt', [LlmsController::class, 'index'])->name('llms');
Route::get('/llms-full.txt', [LlmsController::class, 'full'])->name('llms-full');
Route::get('/manifest.webmanifest', ManifestController::class)->name('manifest');

// M14 — public, no authentication. EnsureApplicationIsInstalled already
// exempts this path so it stays reachable even mid-outage.
Route::get('/status', [StatusController::class, 'index'])->name('status');

// Data endpoint for the global search modal (M12.1) — deliberately never
// an Inertia page; search is an interaction, not a destination.
Route::get('/search', [SearchController::class, 'results'])->name('search');

Route::get('/contact', [PageController::class, 'contact'])->name('contact');

// M17.2 — the project-requirements/client-discovery intake. Its own
// dedicated public page (same convention as /contact), reachable by a
// guest or an authenticated client alike; submissions post to the
// existing generic /forms/{slug}/submit endpoint below.
Route::get('/start-a-project', [PageController::class, 'startProject'])->name('start-project');
Route::post('/contact', [ContactController::class, 'store'])
    // Prefixed so this doesn't share a counter with other unprefixed
    // throttle:X,Y routes on the same visitor (see routes/auth.php).
    ->middleware('throttle:5,1,contact-store')
    ->name('contact.store');

// M17 — the one public submission endpoint every embedded Form Builder
// form posts to. Prefixed throttle bucket, same posture as contact-store.
Route::post('/forms/{form:slug}/submit', [FormSubmissionController::class, 'store'])
    ->middleware('throttle:10,1,form-submit')
    ->name('forms.submit');

// M17.1 — only ever reached when public/storage isn't a working symlink
// (some hosts disable symlink() outright): public/.htaccess's own
// `!-f` condition means Apache serves a real symlink's target directly
// and never routes here at all when one exists.
Route::get('/storage/{path}', [StorageFallbackController::class, 'show'])
    ->where('path', '.*')
    ->name('storage.fallback');
