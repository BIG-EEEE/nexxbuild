# NexxBuild CMS (`backend/`)

Laravel 13 admin and read-only content API for the NexxBuild website. The public website is the Next.js app in `../frontend`; it reads content from this API and is told when content changes.

Source: a snapshot of the owner's KMD Agency platform, adapted for NexxBuild. See `../docs/M5-KMD-SOURCE-PROVENANCE.md`.

## What runs here
- **Admin portal** (`/login`, then `/portal/admin/...`): services, projects, technologies, FAQs, testimonials, navigation, media, site settings, SEO, redirects. Gated by roles and the `manage-website` permission.
- **Public API** (`/api/v1`, GET only, anonymous): `site`, `navigation`, `services`, `services/{slug}`, `projects`, `projects/{slug}`, `technologies`, `faqs`, `testimonials`, `sitemap`, `redirects`. Contract and rules: `../docs/API-CONTRACT.md`.
- **Headless mode** (`CMS_HEADLESS=true`, `config/cms.php`): no KMD marketing site, shop, web installer, licence lock or calls to KMD servers. This is how staging and production run.

## Run it locally
Needs PHP 8.3+ (with mbstring, openssl, curl, fileinfo, gd, intl, zip, pdo_sqlite or pdo_mysql), Composer 2 and Node 22.

```bash
composer install
cp .env.example .env && php artisan key:generate
# local database: SQLite is fine
touch database/database.sqlite          # and set DB_CONNECTION=sqlite in .env
php artisan migrate
npm ci --ignore-scripts && npm run build     # admin assets (public/build)

# load the verified NexxBuild content (projects arrive held back, see below)
php artisan nexxbuild:import-content --frontend-public=../frontend/public

# first administrator (password shown once, never stored in a file)
CMS_HEADLESS=true php artisan cms:provision --name="Your Name" --email=you@example.org
CMS_HEADLESS=true php artisan serve --port=8765
```

Point the frontend at it with `API_BASE_URL=http://127.0.0.1:8765` and `CONTENT_SOURCE=api` in `../frontend/.env.local`.

## Content import
`frontend/scripts/export-content.mjs` writes `database/seeders/data/nexxbuild-content.json` from the frontend's own fixtures; `nexxbuild:import-content` loads it (idempotent, keyed by slug). Services are published. **Projects are imported held back** until publication permission is recorded (decisions D-09, D-10, D-22). `--approve-projects="who approved, where"` records it and publishes them in the same run.

## Publishing rules
- A service is public when `status = published`. A project is public only when `is_public`, `published_at` is in the past **and** `permission_recorded_at` is set.
- In headless mode the admin refuses to publish a record the website would reject (no deliverable, search text outside 50 to 170 characters, a public project without recorded permission).
- Changing a published slug stores a permanent redirect (`/api/v1/redirects`).
- Saving content sends one signed request to the frontend (`FRONTEND_REVALIDATE_URL`); the result is recorded in `publish_events`. A failure never loses the saved content.

## Tests
```bash
php vendor/bin/phpunit                 # whole suite (about 1,100 tests, a few minutes)
php vendor/bin/phpunit tests/Feature/Api tests/Feature/HeadlessModeTest.php tests/Feature/Admin/CmsPublishingAdminTest.php
```
Needs a built `public/build` (the admin pages render through Vite) and `memory_limit` of at least 512M for the image tests.

## Do not
Run `php artisan db:seed` on a non-headless install for NexxBuild (it seeds KMD's content); commit `.env`, `database/*.sqlite`, `public/build`, `vendor` or `node_modules`; enable `DEMO_MODE`.
