<?php

namespace App\Support\Cms;

use Illuminate\Support\Str;

/**
 * The admin pages that exist in NexxBuild's headless mode (config/cms.php).
 *
 * The copied KMD platform ships far more than a website CMS: client portal, orders and products,
 * pricing, analytics, licensing and platform operations, a blog and page builder, a form builder,
 * the status page and more. Those are not part of NexxBuild's scope, and licensing in particular must
 * not be reachable. This list is the single source of truth: the middleware answers 404 for every
 * `portal/...` path that does not match, and the sidebar only offers what matches.
 *
 * To bring a module back (for example Inquiries and Forms in M6, Blog and Pages in M7), add its
 * pattern here, add a test, and add it to the sidebar in PortalLayout.tsx.
 *
 * Patterns use Str::is: `*` matches any run of characters, including slashes.
 */
final class Modules
{
    /** @var list<string> */
    private const ALLOWED = [
        // Content dashboard
        'portal',

        // Website content
        'portal/admin/website/services*',
        'portal/admin/website/projects*',
        'portal/admin/website/technologies*',
        'portal/admin/website/faqs*',
        'portal/admin/website/testimonials*',
        'portal/admin/website/project-categories*',

        // Site
        'portal/admin/navigation*',
        'portal/admin/media*',
        'portal/admin/redirects*',
        'portal/admin/seo*',
        'portal/admin/settings',
        'portal/admin/settings/social-links*',
        'portal/admin/settings/google-auth*',

        // People and sign-in email (every sign-in sends a code by email)
        'portal/admin/team*',
        'portal/admin/communications',
        'portal/admin/communications/email/*',

        // M6 — Forms (the Form Builder), restored for contact/enquiry intake.
        // Same `manage-website` boundary as Website content above. Blog and
        // Pages stay blocked; they are not part of this change.
        'portal/admin/forms*',

        // Own account
        'portal/profile*',
    ];

    public static function allows(string $path): bool
    {
        $path = trim($path, '/');

        // Only the admin portal is restricted here; auth routes and the API have their own rules.
        if ($path !== 'portal' && ! str_starts_with($path, 'portal/')) {
            return true;
        }

        // No path tricks: dot segments, doubled or backslash separators never match.
        if (str_contains($path, '..') || str_contains($path, '//') || str_contains($path, '\\')) {
            return false;
        }

        return Str::is(self::ALLOWED, $path);
    }

    /** @return list<string> */
    public static function patterns(): array
    {
        return self::ALLOWED;
    }
}
