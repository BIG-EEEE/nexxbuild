# M5-CMS-HANDOFF: what the frontend expects from the Laravel CMS and public API

## Outcome of M5 against this handoff (2026-10-29)
Built in `backend/` and `frontend/src/lib/content/api-source.ts`; verified locally only (`M5-TEST-RESULTS.md`). Where reality differs from the sections below:
- **Section 1 (swap):** done as `createApiSource` behind `CONTENT_SOURCE` (`fixtures` default, `api` opt-in). The two schema sets were reconciled: `src/lib/api/schemas.ts` now holds only envelopes, pagination, errors and the sitemap entry; `src/lib/content/schema.ts` is the single content schema. The API is built per request (React `cache`), not once per process, so revalidation takes effect.
- **Section 5 (status):** the API returns published records only and always `status: "published"`. The `review` state exists only as "held back" in the CMS (project without recorded permission). A preview host cannot yet see held-back records through the API; use `CONTENT_SOURCE=fixtures` with `CONTENT_PREVIEW=true` for that.
- **Section 6 (endpoints):** base path is `/api/v1`. Implemented: site, navigation, services, projects, technologies, faqs, testimonials, sitemap, redirects. Not built: homepage, posts, pages, enquiries.
- **Section 7 (slug redirects):** done (`redirects` table, created automatically on a slug change, `GET /api/v1/redirects`). The frontend does **not yet apply them**: wiring `redirects` into `next.config` or middleware is an open step.
- **Section 9 (invalid records):** decided and built: an invalid record is dropped and logged, and references to it are removed from other records; `strict` mode fails instead. With no cache and the API down the page shows the error state, never fixtures.
- **Section 10 (revalidation):** Laravel sends one signed request per save (`FrontendRevalidator`); failures are recorded in `publish_events`. The frontend's 600 s fallback is unchanged.
- **Section 12 (decisions):** items 1 to 3 and 9 remain open and gate publication: every project is imported **held back** until permission is recorded in the admin.

Read with `API-CONTRACT.md` (proposed endpoints), `CONTENT-MODEL.md` (mapping to the existing admin) and `CMS-SEO-REQUIREMENTS.md`. This document adds what M4 fixed in code. **None of the endpoints below exist yet**; they are the contract M5 must satisfy so the pages need no rewrite.

## 1. How the swap works
The frontend reads content only through `src/lib/content/repository.ts`: `createContent(source, visibility)`. Today the source is `fixtureSource` (`src/content/*`). In M5, add `apiSource: ContentSource` that fetches the API with the existing `apiGet` (server-only, anonymous, tagged cache) and returns raw JSON. The repository then validates it with the schemas in `src/lib/content/schema.ts`, checks relationships, applies visibility and serves the pages. No page, component or layout changes.

```ts
type ContentSource = {
  services(): Promise<unknown>;      // array of Service
  projects(): Promise<unknown>;      // array of Project
  technologies(): Promise<unknown>;  // array of Technology
};
```
Pagination: the repository expects the complete list. The adapter must page through `?page=&per_page=50` and concatenate (the portfolio is small). Detail pages are served from the same list, so one revalidation tag refreshes lists and details together.

**Reconcile two schema sets in M5.** `src/lib/api/schemas.ts` (written in M2, snake_case `published_at`, `og_image`) models the proposed API; `src/lib/content/schema.ts` (M4) is what pages use. They overlap for services and projects. Make the content schema canonical: either map the API JSON to it in the adapter or delete the overlapping M2 service and project schemas. Do not keep both.

## 2. Service fields
| Field | Type | Required | Rule and source (`CONTENT-MODEL.md`) |
|---|---|---|---|
| `slug` | string | yes | Slug rules, section 7. Unique. `Service.slug` |
| `name` | string | yes | `Service.name` |
| `tier` | `primary` or `supporting` | yes | **New**: `Service.tier` (enum). Decides the group on `/services` |
| `order` | int >= 0 | yes | **New or reuse**: sort order |
| `summary` | string | yes | One sentence. Shown on cards and the homepage bento |
| `status` | `published` / `review` / `draft` | yes | `Service.status`. The API returns `published` only (section 5) |
| `headline` | string | yes | `Service.hero_heading` (**add**) |
| `intro` | string[] (>= 1) | yes | `Service.hero_copy` (**add**), one paragraph per item |
| `problems` | string[] | no | **Add** json |
| `deliverables` | {title, description}[] (>= 1) | yes | `Service.whats_included` json (**add**) |
| `technologies` | {id, label?}[] | no | Existing `technologies` pivot; `label` is a qualifier such as a version |
| `process` | {title, description}[] | no | `Service.process_steps` json (**add**). When absent the shared seven homepage steps are shown |
| `faqs` | {question, answer}[] | no | Existing `Faq` (morph to service), published only |
| `relatedServices` | slug[] | no | Editorial neighbours. **Project relationships are not stored here** |
| `cta` | {label, href} | no | Defaults to "Start a project" / `/contact` |
| `seo.title` | string, 1 to 70 | yes | `SeoMeta.title`, without the brand suffix (the frontend adds " \| NexxBuild") |
| `seo.description` | string, 50 to 170 | yes | `SeoMeta.description` |
| `seo.image` | Media | no | `SeoMeta.og_image`; the brand image is used when absent |

## 3. Project fields
| Field | Type | Required | Rule and source |
|---|---|---|---|
| `slug`, `name`, `order` | as services | yes | `Project.slug`, `Project.title` |
| `category` | string | yes | Short display label, e.g. "SaaS, automation". Free text, not a filter taxonomy yet |
| `summary` | string | yes | `Project.excerpt` |
| `cover` | Media or null | yes (nullable) | A project with no cover renders its name on a plain panel, never a placeholder picture |
| `services` | slug[] | yes | **The only place the project to service relationship lives.** From the existing `Project` to `Service` pivot. Only services the project truly evidences |
| `status` | enum | yes | Maps from `Project.is_public` and `published_at` (section 5) |
| `context` | string[] | no | What the product is. `Project.client_background` or description |
| `work` | {title, description}[] | no | What was built (`ProjectSection` or json) |
| `solution` | string[] | no | How it works (`Project.strategy`) |
| `technologies` | {id, label?}[] | no | Existing `technologies` pivot |
| `screenshots` | {media, caption?}[] | no | Existing `Media` collection. The cover is not repeated as a screen (the frontend filters it) |
| `externalUrl` | absolute URL | no | Only when the owner approves a public link. No button renders when absent |
| `outcomes` | string[] | no | **Verified results only**, each with a source and recorded permission. `Project.results`. Empty means no "Results" section |
| `seo.*` | as services | yes | `SeoMeta` |

`Project.internal_notes`, `budget`, `client_id`, client names without permission, and any admin or dashboard screenshot are never serialised. **Never Bizma; never the Cadence admin.**

## 4. Shared types
- **Media**: `{ url, width, height, alt }`. `url` absolute `https` (or root-relative for assets shipped with the frontend). `alt` is required and non-empty: the schema rejects an image without it, and the CMS should block publishing without it.
- **Technology** (catalogue): `{ id (slug), name, logo? }`. `logo` is an official coloured SVG path; entries without one render as text chips. Brand-use terms are open (D-21).
- **Publication status**: below.

## 5. Publication workflow and visibility
| Status | Meaning | Production API | Preview |
|---|---|---|---|
| `published` | public | returned | returned |
| `review` | complete, waiting for the owner (client permission, attribution) | **not returned** | returned to a non-production frontend with `CONTENT_PREVIEW=true` |
| `draft` | being written | **not returned** | not returned |

- The production API returns **published records only** and answers `404`, never `403`, for anything else (`API-CONTRACT.md`, section 3). Even if a `review` record leaked into a production response, the frontend hides it (`isVisible`), as defence in depth.
- Mapping to the existing admin: `Service.status = published`; `Project.is_public = 1 AND published_at <= now()`. Add a way to hold a finished project in `review` (a status or a boolean) with a required "permission recorded" field and a link to the approval.
- **Publish checks** (`CMS-SEO-REQUIREMENTS.md`, M5 priority): title and description present and within the limits above, cover or explicit "no cover", alt text on every image, unique slug, no broken internal links, permission recorded for projects.
- Currently all four projects are `review`. Publishing one must make navigation, the footer, `/work`, the sitemap and the service pages follow automatically (they already do).

## 6. Public API requirements (additions to `API-CONTRACT.md` section 2)
- `GET /api/public/services`, `GET /api/public/projects`, `GET /api/public/technologies`: arrays shaped as above, `{ data, meta }` envelope, allow-list serialisers, anonymous, no cookies, rate-limited reads.
- Detail endpoints may exist, but the frontend does not need them in M5 (one list per type is enough).
- `GET /api/public/sitemap`: `{ data: [{ path, lastmod? }] }` for published, indexable paths. The frontend currently derives service and project paths from the content layer; switch to this endpoint, or keep deriving, but never list a non-published record. `lastmod` must be a deliberate `content_updated_at`, not `updated_at`.
- Errors: `{ message, errors? }` with correct status codes. The frontend treats a failed or invalid response as an error state, never as empty content (see section 9).
- Tests per endpoint: "draft not returned", "review not returned", "private field absent", "unpublished detail is 404".

## 7. Slug rules
Lowercase letters, digits and single hyphens (`^[a-z0-9]+(?:-[a-z0-9]+)*$`), 1 to 80 characters, unique per type, no reserved words (`new`, `edit`, `api`, `admin`). The frontend enforces the pattern. **Changing a published slug must create a 301 redirect** (`CMS-SEO-REQUIREMENTS.md`: a redirects table is required, M5). Service slugs are fixed by `SITEMAP.md` and should be locked after launch.

## 8. Frontend content-access interfaces (stable)
`getServices()`, `getServiceBySlug(slug)`, `getProjects()`, `getProjectBySlug(slug)`, `getProjectsForService(slug)`, `getServicesForProject(project)`, `getRelatedServices(service)`, `getRelatedProjects(project, limit)`, `getTechnologies(refs)`, `getSitemapPaths()`. Relationships are derived and resolve only to visible records. Build fails on a broken reference (unknown service or technology, duplicate slug), so the CMS must not allow deleting a service or technology that a published record references.

## 9. Validation, errors and fallback
- Validation: every record is parsed by Zod at the repository. A single invalid record currently fails the whole load (loud, by design, for fixtures). **For the live API decide the production behaviour in M5:** recommended, skip an invalid record, log it, and keep serving the rest; fail the build only in CI.
- API unavailable: serve the last cached data (Next fetch cache with the 600 s fallback and tags). If there is no cache, services and projects pages must show the existing error state, not an empty list and not invented content.
- Unknown or hidden slug: `notFound()` (HTTP 404, noindex).
- Missing optional fields: sections disappear (tested), nothing is padded.

## 10. Cache invalidation and revalidation
- Tags already defined in `src/lib/api/endpoints.ts`: `services`, `projects`, `sitemap`. Use them on the adapter's fetches.
- Laravel calls `POST /api/revalidate` (HMAC-SHA256 signature, timestamp within 5 minutes, allow-listed tags; closed with 503 until `REVALIDATE_SECRET` is set) on publish, unpublish, slug change and delete. Send the tags for the changed type plus `sitemap`.
- **Static pages and visibility:** the pages are prerendered at build and revalidated by tag. `APP_ENV` and `CONTENT_PREVIEW` are read at build and render time, so a preview host must be built with `CONTENT_PREVIEW=true` and production without it. Add a tag-level revalidation test in M5.
- Add a fallback revalidation interval (600 s) so a missed webhook heals itself.

## 11. Image URL conventions
Absolute `https` URLs on the CMS media host, served with long-lived caching, WebP preferred, **always with width and height** (the frontend reserves space, so there is no layout shift). Add the host to `images.remotePatterns` in `next.config.ts`; until then project images use `unoptimized` because they are already WebP. Recommended sizes: cover at least 1200 px wide; screenshots at their natural size; phone screens in portrait. Alt text is mandatory and describes what is visible, not the client's marketing copy.

## 12. Unresolved decisions that block or shape M5
1. Client permission to show each project's screenshots (D-09) and the credit for KMD-built work (D-22). Until recorded, every project stays `review`.
2. Whether the approved homepage's four projects stay visible while the project pages are hidden in production (owner decision; see `M4-IMPLEMENTATION-REPORT.md`, section 12).
3. Real project outcomes (none verified), external links (none approved), and the client's challenge for each case study.
4. Which service evidences "API and systems integration" (storefront payments are unconfirmed). Until then it has no related project.
5. Whether services get an `order` and `tier` editable in the CMS or stay fixed in code.
6. Contact email, phone and social profiles (D-11) for the footer, structured data and enquiry notifications.
7. Brand-use terms for technology logos (D-21).
8. Behaviour on an invalid CMS record in production (section 9).
9. The Cadence screenshots show third-party branding and an order notice with a customer's first name and initial; the Qavero screenshots show sample workspace data. Confirm or replace before publication.
