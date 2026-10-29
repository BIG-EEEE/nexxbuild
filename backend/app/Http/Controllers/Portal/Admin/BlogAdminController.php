<?php

namespace App\Http\Controllers\Portal\Admin;

use App\Http\Controllers\Controller;
use App\Models\Post;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The M13 Blog hub — mirrors the M10 Website Manager / M11 Commerce /
 * M12 Communications pattern: one entry point over Posts/Categories/Tags,
 * not three separate top-level nav items (M13 §27).
 */
class BlogAdminController extends Controller
{
    public function index(Request $request): Response
    {
        abort_unless($request->user()->can('manage-website'), 403);

        return Inertia::render('Portal/Admin/Blog/Index', [
            'postCount' => Post::query()->count(),
            'draftCount' => Post::query()->where('status', 'draft')->count(),
        ]);
    }
}
