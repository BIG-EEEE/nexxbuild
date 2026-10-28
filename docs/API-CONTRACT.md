# API-CONTRACT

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
