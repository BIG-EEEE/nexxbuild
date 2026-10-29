<?php

/*
|--------------------------------------------------------------------------
| NexxBuild CMS mode
|--------------------------------------------------------------------------
| This backend started as a copy of the KMD Agency platform, which is a packaged product: it ships a
| public marketing site, a shop, a web installer, licence activation and an update client. NexxBuild
| uses only its admin portal and a read-only content API (routes/api.php); the public website is the
| Next.js frontend.
|
| CMS_HEADLESS=true (production, staging) switches the rest off:
|   - no public pages, shop, checkout or page catch-all (routes/web.php registers none of them);
|   - no web installer: the first administrator is created with `php artisan cms:provision`;
|   - no licence enforcement and no scheduled calls to the KMD licence or update servers: this is the
|     owner's own instance (docs/M5-KMD-SOURCE-PROVENANCE.md), so nothing phones home;
|   - "/" redirects to the admin login.
| Leave it false only to run KMD's own test suite and the original behaviour.
*/
return [
    'headless' => (bool) env('CMS_HEADLESS', false),
];
