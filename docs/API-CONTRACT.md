# API-CONTRACT

## M5 update (2026-10-29): what is implemented
The read-only content API is built in `backend/routes/api.php` and verified by `backend/tests/Feature/Api`. It supersedes sections 2 and 3 where they differ.

- **Base path `/api/v1`** (not `/api/public`). The frontend client (`frontend/src/lib/api/client.ts`) uses it.
- **Implemented, GET only, anonymous, stateless (no cookies, no CSRF):** `site`, `navigation`, `services`, `services/{slug}`, `projects`, `projects/{slug}` (`?service=<slug>&featured=1`), `technologies`, `faqs` (`?service=<slug>`), `testimonials`, `sitemap`, `redirects`.
- **Not implemented, by decision:** `homepage` (the homepage is static HTML, see `M5-IMPLEMENTATION-REPORT.md`), `posts`, `pages` (no blog or CMS pages are built on the website), `enquiries` (M6). `POST /api/revalidate` is on the frontend and is called by Laravel.
- **Shapes** equal the frontend content schemas (`frontend/src/lib/content/schema.ts`, camelCase): a service has `slug, name, tier, order, summary, status, headline, intro[], problems[], deliverables[{title,description}], technologies[{id,label?}], faqs[], relatedServices[], seo{title,description,image?,...}`, plus optional `icon`, `process[]`, `cta`. A project has `slug, name, category, summary, cover|null, services[], order, status, context[], work[], solution[], technologies[], screenshots[{media,caption?}], outcomes[], seo`, plus optional `externalUrl`. Real responses are recorded in `frontend/src/lib/content/__fixtures__/` and the frontend is tested against them.
- **Lists:** `{ data, meta: { page, per_page, total } }`, `per_page` 1 to 50 (default 50, 422 above). Single items and other endpoints: `{ data }`.
- **Visibility:** services `status = published`; projects `is_public` **and** `published_at` in the past **and** `permission_recorded_at` set. Anything else is `404 {"message":"Not found."}`, identical for an unknown and an unpublished slug, never 403. A related service or technology that is not public is dropped from the record that points to it.
- **Never returned:** `client_id`, `budget`, `internal_notes`, dates, `role`, the permission fields, users, enquiries, licence, analytics or status-page settings. Serialisers are explicit allow-lists (`backend/app/Http/Resources/V1`); a test fails if a private field appears or a field is added without updating the documented list.
- **Images:** `{url,width,height,alt}`; an image missing alt text or size is omitted rather than guessed. `/storage/...` becomes an absolute URL on the CMS origin; `https://` URLs are kept; other root-relative paths belong to the website and stay relative.
- **Headers:** `200` responses `Cache-Control: public, max-age=60, s-maxage=300, stale-while-revalidate=600`; errors `no-store`. Throttle 120 per minute per address.
- **Revalidation:** Laravel sends one signed `POST` per save to the frontend (tags `services`, `projects`, `sitemap`; HMAC-SHA256 of the raw body in `x-nexxbuild-signature`; timestamp valid for 5 minutes). Attempts are recorded in `publish_events`.
- **Redirects:** `GET /api/v1/redirects` lists `{from, to, status}` created when a published slug changes. Validated on save: internal paths only, no loops.

## 1. Verified existing endpoints (from `routes/public.php`)

None return JSON content for a third-party frontend. All are Inertia/HTML except where noted.

| Method | Path | Returns | Throttle |
|---|---|---|---|
| GET | `/`, `/about`, `/services`, `/services/{slug}`, `/work`, `/work/{slug}`, `/pricing`, `/contact`, `/start-a-project` | Inertia page | none |
| GET | `/blog`, `/blog/{slug}`, `/blog/category/{slug}`, `/blog/tag/{slug}`, `/blog/author/{slug}` | Inertia page | none |
| GET | `/blog/feed`, `/sitemap.xml`, `/robots.txt`, `/llms.txt`, `/llms-full.txt`, `/manifest.webmanifest` | XML/text/JSON | none |
| GET | `/search` | **JSON** (global search modal) | none |
| POST | `/contact` | redirect | `5/min` (`contact-store`) |
| POST | `/forms/{slug}/submit` | Form Builder submission | `10/min` (`form-submit`) |

Conclusion: **no reusable content API exists.** `/forms/{slug}/submit` is reusable for enquiries.

## 2. Proposed endpoints (NOT built)

All under `/api/public`, `GET`, JSON, published content only, versioned later if needed. Pagination: `?page=&per_page=` (max 50). Every list returns `{ data: [...], meta: { page, per_page, total } }`.

| Method | Path | Notes |
|---|---|---|
| GET | `/site-settings` | brand, logos (absolute URLs), contact, socials, default SEO, footer |
| GET | `/navigation` | grouped by `group`, active only |
| GET | `/homepage` | hero, blocks, resolved featured projects/services/testimonials/FAQs |
| GET | `/services`, `/services/{slug}` | detail includes FAQs, related projects, SEO |
| GET | `/projects`, `/projects/{slug}` | `?category=&service=&featured=`. Detail includes sections, media, technologies, SEO |
| GET | `/testimonials` | published only |
| GET | `/faqs` | `?service=` optional |
| GET | `/posts`, `/posts/{slug}` | published, with category, author |
| GET | `/pages/{slug}` | About, Process, Privacy, Terms |
| GET | `/sitemap` | list of paths and lastmod for the frontend sitemap |
| POST | `/enquiries` | proxy to Form Builder pipeline. Body: name, email, company, project_type, budget, timeline, description, url, honeypot, captcha token. Returns `201 { id }` or `422 { errors }`. Never echoes private data |
| POST | `/api/revalidate` (Next.js side) | HMAC-signed, called by Laravel on publish |

## 3. Rules

- Serializers are allow-lists. Excluded always: `internal_notes`, `budget`, `client_id`, user emails, enquiry data, draft or archived records.
- Absolute media URLs with `width`, `height`, `alt`.
- Errors: `{ "message": "...", "errors": {field: [..]} }` with correct status codes (404 for unpublished, never 403, to avoid revealing drafts).
- Rate limits: named buckets, reads generous (for example 120/min/IP), enquiry 5 to 10/min/IP.
- No cookies, no CSRF on `/api/public` (stateless GET). Enquiry POST is protected by throttle, honeypot and captcha instead. Confirm this choice with the existing `web` middleware stack.
- CORS: not needed if Next.js fetches server-side and proxies the enquiry. If the browser must call Laravel directly, allow only the site origin.
- Tests: each endpoint has a "draft not returned" test and a "private field absent" test.
