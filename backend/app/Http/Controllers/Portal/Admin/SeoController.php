<?php

namespace App\Http\Controllers\Portal\Admin;

use App\Http\Controllers\Controller;
use App\Models\SiteSetting;
use App\Support\Seo\SeoAudit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Admin > SEO & AI search: the health check (SeoAudit) plus the one
 * AI-crawler policy switch. Super Admin only (manage-settings), because the
 * switch changes robots.txt for the whole site.
 */
class SeoController extends Controller
{
    public function index(SeoAudit $audit): Response
    {
        $checks = $audit->run();
        $settings = SiteSetting::current();

        return Inertia::render('Portal/Admin/Seo/Index', [
            'checks' => $checks,
            'summary' => SeoAudit::summarize($checks),
            'aiTraining' => (bool) ($settings->seo_ai_training ?? true),
            'siteUrl' => rtrim((string) config('app.url'), '/'),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate(['ai_training' => ['required', 'boolean']]);

        SiteSetting::current()->update(['seo_ai_training' => $validated['ai_training']]);

        return back()->with('success', $validated['ai_training']
            ? 'AI training crawlers are allowed again.'
            : 'AI training crawlers are now blocked. Answer engines can still cite the site.');
    }
}
