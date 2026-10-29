<?php

namespace App\Http\Controllers\Portal\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The M10 §7/§27 Website Manager — an information-architecture layer
 * over the existing M6 systems, not a new CMS. Every card links into a
 * page that already exists; this controller only decides which cards a
 * given permission set can see, mirroring the same manage-website/
 * manage-settings split the route file already enforces on each target.
 */
class WebsiteManagerController extends Controller
{
    public function index(Request $request): Response
    {
        abort_unless($request->user()->can('manage-website'), 403);

        return Inertia::render('Portal/Admin/WebsiteManager/Index', [
            'canManageSettings' => $request->user()->can('manage-settings'),
        ]);
    }
}
