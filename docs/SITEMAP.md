# SITEMAP

Trailing-slash policy: no trailing slash, lowercase, hyphenated slugs. Domain is **C** (see decisions).

## Launch pages
| URL | Audience | Intent | Primary action | Template | Index |
|---|---|---|---|---|---|
| `/` | all | understand and trust | Start a project | home | yes |
| `/services` | evaluators | compare capabilities | pick a service | services-index | yes |
| `/services/website-design-development` | business owners | commissioning a website | enquire | service | yes |
| `/services/ecommerce-development` | sellers | online store | enquire | service | yes |
| `/services/custom-software-web-applications` | ops leads | custom system | enquire | service | yes |
| `/services/mobile-app-development` | founders | mobile product | enquire | service | yes |
| `/services/ai-business-automation` | ops leads | automate work | enquire | service | yes |
| `/services/api-systems-integration` | technical buyers | connect systems | enquire | service | yes |
| `/work` | evaluators | see proof | open project | work-index | yes |
| `/work/afrimall` `/work/cadence-storefront` `/work/qavero` `/work/photonnic` | evaluators | detail | enquire | project | yes |
| `/about` | evaluators | who we are | contact | page | yes |
| `/process` | evaluators | how engagement works | enquire | page | yes |
| `/contact` | all | start a project | submit form | contact | yes |
| `/privacy`, `/terms` | all | legal | none | legal | yes, low priority |
| `/404` | all | recover | home | error | no |

## Later
`/insights` and `/insights/{slug}` (after 3 quality articles), `/faq` (merge into service pages first), `/work/{case-study}` (when a story and permission exist), industry pages (only if validated).

## Not to exist
Location pages made by swapping city names, tag archives, thin author pages, search-result pages in the index.

## Never indexed
Admin host (`admin.<domain>`), staging host, `/api/*`, thank-you page (noindex), preview URLs.

## Utility
`/sitemap.xml`, `/robots.txt`, `/llms.txt` (optional), `/manifest.webmanifest`, favicon set from the kit.

## Per-page indexing notes
Canonical to itself, one H1, breadcrumbs on services and work, unique title/description, Open Graph image from the kit (`og-image-1200x630.png`) until per-page images exist.

## Implementation status (M4, 2026-10-29)
Built on branch `m4-services-portfolio`: `/services`, the six `/services/{slug}` pages, `/work` and the four `/work/{slug}` pages. Services are public. `/work` and the project pages are hidden in production (404, not in the sitemap, not in navigation) until each project is approved for publication; `/work` is indexable only while at least one project is public.
