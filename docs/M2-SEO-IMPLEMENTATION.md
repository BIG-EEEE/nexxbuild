# M2-SEO-IMPLEMENTATION

Technical SEO infrastructure only. Nothing here guarantees rankings or traffic (`SEO-STRATEGY.md`). No keyword data exists yet.

## Implemented
| Area | Implementation | Where | Verified by |
|---|---|---|---|
| Metadata | One `buildMetadata({title, description, path, image, indexable})` builds title, description, canonical, Open Graph, Twitter card and robots for every page. Title template `%s \| NexxBuild`; home uses `NexxBuild: Built for What's Next.` | `lib/seo/metadata.ts`, `app/layout.tsx` | e2e (title, canonical, robots meta, `og:image`, `twitter:card`) |
| Canonical + URL policy | Absolute canonical from `SITE_URL`; lowercase, no trailing slash, no query/fragment; `trailingSlash: false` | `lib/seo/urls.ts`, `next.config.ts` | 3 unit tests, e2e |
| Indexing by environment | Only `APP_ENV=production` is indexable. Dev/staging: `noindex, nofollow` meta, `Disallow: /` in robots.txt, empty sitemap | `lib/seo/indexing.ts`, `robots.ts`, `sitemap.ts` | unit tests; e2e on a production build; live site |
| robots.txt | Production: `Allow: /`, `Disallow: /api/`, sitemap URL. Not relied on for protection: staging needs HTTP auth | `app/robots.ts` | e2e, live `curl` |
| sitemap.xml | Built from `config/routes.ts`: only `status: "live"` and `indexable: true` routes. Today: `/` only. No `lastmod` (no real date exists), no invented project/article URLs | `app/sitemap.ts`, `config/routes.ts` | unit tests, e2e, live `curl` |
| Structured data | `Organization` and `WebSite` on `/`, `BreadcrumbList` on `/contact`. Deliberately omitted: address, phone, rating, review, price, founding date, `sameAs`, email (none supplied) | `lib/seo/jsonld.ts`, `components/seo/json-ld.tsx` | unit test (forbidden-field list), e2e (parsed JSON-LD), `</script>` escaping test |
| Semantic HTML | Landmarks (`header`, `nav` x2 with labels, `main`, `footer`, labelled `section`s), skip link, one `h1`, no skipped heading levels | components | e2e heading-outline test, axe |
| Crawlable navigation | Real `<a href>` links (anchors on the home shell); full-screen menu links are in the DOM, `inert` only while closed | `site-header`, `mobile-menu` | e2e |
| Content without JS | Reveal/animation are enhancements; the e2e suite loads the page with JavaScript disabled and asserts the H1 and service content are visible | `reveal.tsx`, `globals.css` | e2e |
| Images | `next/image` with intrinsic width/height (no CLS); AVIF/WebP enabled; brand SVGs unoptimised. Fixture screenshots are hidden in production | | CLS measured 0 |
| Fonts | `next/font/local`, `display: swap`, size-adjusted fallback | | CLS measured 0 |
| Social image | Brand kit `og-image-1200x630.png` for every page until per-page images exist | `public/og` | e2e |
| PWA basics | `manifest.webmanifest`, `icon.svg`, `apple-icon.png`, 192/512 icons | | build output |
| 404 | Real HTTP 404 with a recovery link | `not-found.tsx` | e2e |
| `/contact` | `noindex`, excluded from the sitemap until M6 | | e2e |

## Policy decisions (assumptions, to be confirmed)
- **Canonical host: the apex (`nexxbuild.org`), `www` redirects to it.** One host is the documented requirement; apex is the assumption for D-03.
- **HTTPS and HSTS:** TLS is issued after DNS points at the VPS. HSTS is intentionally **not** enabled until HTTPS is verified end to end.
- **No `hreflang`** (single language).

## How the Laravel CMS will supply metadata (M5)
1. `seo_meta` already stores `title`, `description`, `canonical_url`, `robots`, `og_image` (`CMS-SEO-REQUIREMENTS.md`). The proposed API returns them in `seo` (`lib/api/schemas.ts: seoSchema`).
2. A page's `generateMetadata` calls the API, then `buildMetadata({ title: seo.title, description: seo.description, path, indexable: !seo.robots?.includes("noindex") })`; `image` takes `og_image`. The function signature does not change.
3. `canonical_url` overrides the computed canonical only if it is absolute and on the canonical host (validate in the CMS, per the requirements file).
4. `api.sitemap()` (already typed) becomes a second source in `app/sitemap.ts`, merged with `config/routes.ts`; `lastmod` comes from the CMS `content_updated_at` once that column exists.
5. Laravel calls the signed `POST /api/revalidate` with tags `services | projects | sitemap` on publish; a 10-minute time-based fallback is built into `apiGet`.
6. Needed from the CMS (not in M2): `og_title`/`og_description`, redirects table, `content_updated_at`, breadcrumb label overrides.

## Deferred
Per-page metadata for services/work/about (M4, M7), redirect table and 301 handling (M5, M9), Search Console and analytics (M7/M9), keyword validation (needs a tool, D-18), Core Web Vitals field data (after launch), `llms.txt` (optional, `SITEMAP.md`), HSTS and any www to apex redirect verification (M9).
