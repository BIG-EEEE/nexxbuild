<?php

/*
|--------------------------------------------------------------------------
| Public frontend (Next.js) integration
|--------------------------------------------------------------------------
| The CMS tells the public site when content changes by sending a signed request to the frontend's
| POST /api/revalidate. Both values come from the environment; the secret is never sent to a browser
| and never written to logs or to the publish_events table. Leave the URL empty to switch the hook
| off (local development, tests): saves still work, nothing is sent.
*/
return [
    'revalidate_url' => env('FRONTEND_REVALIDATE_URL'),
    'revalidate_secret' => env('FRONTEND_REVALIDATE_SECRET'),
    'revalidate_timeout' => (int) env('FRONTEND_REVALIDATE_TIMEOUT', 5),
    // Public address of the website, used for "View on website" links in the admin.
    'site_url' => env('FRONTEND_SITE_URL', 'https://nexxbuild.org'),
];
