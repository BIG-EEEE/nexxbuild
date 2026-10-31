<?php

namespace App\Support\Pages;

/**
 * Every top-level path segment already owned by a real route (see
 * routes/public.php, auth.php, install.php, portal.php, commerce.php).
 * The dynamic Page resolver route is registered last in web.php so
 * registration order already protects these — this list is a second,
 * explicit line of defense: it gives an admin a clear validation error
 * instead of silently creating a page that could never actually be
 * reached.
 */
class ReservedSlugs
{
    public const ALL = [
        'about', 'services', 'work', 'pricing', 'blog',
        'sitemap.xml', 'robots.txt', 'manifest.webmanifest',
        'status', 'search', 'contact', 'storage',
        'shop', 'cart', 'checkout', 'receipt', 'forms',
        'install', 'login', 'auth', 'forgot-password', 'reset-password',
        'invitations', 'verify-email', 'portal',
    ];
}
