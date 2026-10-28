# SEO-STRATEGY

No ranking or traffic is promised. Search-engine behaviour must be checked against Google's own documentation (Search Central) during M8; no source was fetched in M1.

## Principles
People-first content, clear intent per page, crawlable pages, honest claims, evidence-led improvement, legitimate links, continuous measurement. Never: keyword stuffing, doorway or city-swap pages, hidden text, fake reviews, fake locations, mass thin content, link schemes.

## Technical SEO
| Area | Intended behaviour | Verify at |
|---|---|---|
| Rendering | Next.js server rendering or static generation with revalidation for every public page; critical text in the initial HTML | M2, M8 |
| Metadata | Unique title and description per page from the CMS, template fallback, Open Graph and Twitter tags | M2, M5 |
| Canonicals | Self-referencing, absolute, no query strings. Pagination pages canonicalise to themselves | M2 |
| Sitemap/robots | Generated sitemap of indexable canonical URLs only; `robots.txt` allows public site, blocks admin and staging | M2, M9 |
| URLs | Lowercase, hyphenated, no trailing slash, one hostname (www or apex, chosen once, other redirects 301) | M2 |
| Redirects | 301 for moved slugs, 410 for removed content, no chains. Central table in the CMS (not present today) | M5 |
| Internal links | Breadcrumbs on services and work, related links on every detail page, no orphan pages | M4, M8 |
| Structured data | Organization, WebSite, BreadcrumbList; Article for real articles; Service/CreativeWork only if the visible page supports it. No review, rating, price or address data without real values | M7 |
| Images | Real dimensions, responsive sizes, WebP/AVIF, descriptive alt text, lazy-load below the fold, priority for hero | M2 |
| Performance | Measure Core Web Vitals on production, set targets after baseline | M8, M9 |
| JavaScript | Content never depends on client-only rendering; marquee and globe are enhancements | M3 |
| Staging | Separate hostname, `noindex`, HTTP auth | M9 |
| HTTPS | Full HTTPS, HSTS after verification | M9 |
| International | Single language at launch. `hreflang` only if localised pages exist | later |
| Faceted pages | Project filters use client state or `noindex` parameters | M4 |

## On-page process
Per page: define the search intent, one H1, headings that answer sub-questions, title and description written for people, evidence (projects, screenshots), internal links, one clear CTA. No word-count or density targets.

## Content-led SEO
Service pages carry commercial intent; case studies carry proof; articles carry informational intent and link to the matching service and case study. A new page must state its distinct intent and the user value before it is created.

## Local and international
No physical address is published until verified. A Google Business Profile is considered only if a real address or service-area business is confirmed. International targeting relies on service pages and case studies; localised pages, currency references and `hreflang` come only when there is real market-specific content.

## Measurement
Google Search Console (ownership TBD), a privacy-conscious analytics tool, enquiry attribution via the CMS, monthly landing-page and query reports. First-party data is reported separately from third-party estimates. See `ANALYTICS-AND-CONVERSION-PLAN.md`.

## Launch acceptance checklist
- Every public URL returns 200, redirects resolve in one hop, 404 page returns 404.
- Each indexable page has a unique title and description, one H1, a canonical.
- `sitemap.xml` contains only indexable canonicals; `robots.txt` correct; staging and admin `noindex`.
- Structured data validates and matches visible content.
- Images have alt text and dimensions; no layout shift from images.
- Core Web Vitals measured on production and recorded as the baseline.
- Search Console and analytics verified; sitemap submitted.
- Passing these does not guarantee rankings.
