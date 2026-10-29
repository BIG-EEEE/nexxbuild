<?php

use App\Http\Controllers\Api\V1\FaqController;
use App\Http\Controllers\Api\V1\NavigationController;
use App\Http\Controllers\Api\V1\ProjectController;
use App\Http\Controllers\Api\V1\RedirectController;
use App\Http\Controllers\Api\V1\ServiceController;
use App\Http\Controllers\Api\V1\SiteController;
use App\Http\Controllers\Api\V1\SitemapController;
use App\Http\Controllers\Api\V1\TechnologyController;
use App\Http\Controllers\Api\V1\TestimonialController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Public content API (read only, anonymous, stateless)
|--------------------------------------------------------------------------
| Served under /api/v1. GET only. Every serialiser is an explicit allow-list
| (app/Http/Resources/V1) and every query goes through a publication scope, so
| drafts, private projects, internal notes, budgets, client ids and enquiries
| can never be returned. Unpublished records answer 404, never 403.
*/
Route::prefix('v1')
    ->middleware(['throttle:120,1', 'api.cache'])
    ->group(function (): void {
        Route::get('site', SiteController::class);
        Route::get('navigation', NavigationController::class);
        Route::get('services', [ServiceController::class, 'index']);
        Route::get('services/{slug}', [ServiceController::class, 'show']);
        Route::get('projects', [ProjectController::class, 'index']);
        Route::get('projects/{slug}', [ProjectController::class, 'show']);
        Route::get('technologies', TechnologyController::class);
        Route::get('faqs', FaqController::class);
        Route::get('testimonials', TestimonialController::class);
        Route::get('sitemap', SitemapController::class);
        Route::get('redirects', RedirectController::class);
    });
