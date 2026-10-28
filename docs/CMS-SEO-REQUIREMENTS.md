# CMS-SEO-REQUIREMENTS

Assessed against the KMD Agency repo (migrations and models read in M0). Status: **S** supported, **P** partial, **N** not supported, **V** needs verification, **D** defer.

| Capability | Status | Evidence | Needed |
|---|---|---|---|
| SEO title, meta description | S | `seo_meta.title`, `description` (morph, via `HasSeo`) | none |
| Canonical URL | S | `seo_meta.canonical_url` | validate absolute URL |
| Indexing directive | S | `seo_meta.robots` default `index,follow` | UI hint when `noindex` is set |
| Social image | S | `seo_meta.og_image` | none |
| Social title, description | N | only the four fields above exist | add `og_title`, `og_description` (nullable) |
| Slug validation | P | `slug` unique on services, projects, posts, pages | reserved-word and format checks |
| Redirect management | N | no redirects table in the 98 migrations | add `redirects` table, auto-create on slug change |
| Publication status/date | S | `status`, `published_at` on posts/pages; `is_public` + `published_at` on projects | unify rules in the API |
| Content update date | P | `updated_at` exists but changes on any edit | add `content_updated_at` set deliberately |
| Author info | P | posts have `author_id`, users have slug and bio | expose in API |
| Breadcrumbs | N | none | derive from URL hierarchy, optional label override |
| Structured data | N | no JSON-LD in CMS | frontend generates from fields; CMS stores facts (business name, logo, social profiles) in `site_settings` |
| Sitemap eligibility | P | `SitemapController` exists | eligibility flag and lastmod, new endpoint for frontend |
| Quality checks before publish | N | none | missing title/description/image, duplicate slug, broken internal links, noindex warning |
| Internal-link and redirect validation | N | none | link checker job, redirect-loop check |
| Preview before publishing | V | not verified in M0 | signed preview URL for drafts |
| Publish audit history | P | `project_activities` for projects only | generic activity log for content |
| Search performance reporting | N | GA4 id only (`site_settings`) | Search Console import, D |
| Enquiry attribution | N | `form_submissions` stores ip, user_agent | add `source`, `landing_page`, `utm_*` captured by the frontend |

## Exposure to the public frontend
Public API returns allow-listed fields only: title, description, canonical, robots, og fields, slug, published and updated dates, author name and slug. Never drafts, internal notes, budgets, client ids, user emails or credentials. Unpublished records return 404.

## Priorities
M5: OG fields, redirects, publish checks, content update date, attribution fields. Later: Search Console import, link checker.
