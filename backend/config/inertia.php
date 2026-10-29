<?php

/*
|--------------------------------------------------------------------------
| Inertia: where the page components live
|--------------------------------------------------------------------------
| The page folder is `resources/js/Pages` (capital P). The package default is the lowercase
| `resources/js/pages`, which only works on a case-insensitive file system (Windows, macOS). On Linux,
| `assertInertia` could not find any component and failed every test that renders an admin page, which
| is how the whole suite would have failed on the server. Pointing the package at the real folder
| makes the page-existence check correct on every platform. Only `pages.paths` differs from the
| package default; the other keys are repeated because a config file replaces the whole `pages` block.
*/
return [
    'pages' => [
        'ensure_pages_exist' => false,
        'paths' => [
            resource_path('js/Pages'),
        ],
        'extensions' => ['js', 'jsx', 'svelte', 'ts', 'tsx', 'vue'],
    ],
];
