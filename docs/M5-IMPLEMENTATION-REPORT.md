# M5 implementation report: Laravel CMS, admin, public API and frontend integration

Branch `feature/m5-laravel-cms`, from `origin/main` at `a15d8bd` (verified current on 2026-10-29). **Built and verified locally. Not deployed, not merged, nothing installed on the VPS.** Verification detail: `M5-TEST-RESULTS.md`.

## 1. Decisions taken
| # | Decision | Why |
|---|---|---|
| 1 | KMD Agency is the CMS foundation; a snapshot of commit `257294d` is in `backend/`; Afrimall was not used | KMD already has services, projects, technologies, FAQs, testimonials, navigation, media, SEO and roles (`ADMIN-AUDIT.md`). The owner confirmed in chat (2026-10-29) that they own it and authorise reuse; recorded in `M5-KMD-SOURCE-PROVENANCE.md`, which also lists what was deliberately **not** copied (KMD marketing images, a named person's photo, manual, README) |
| 2 | **Headless mode** (`CMS_HEADLESS=true`, `backend/config/cms.php`) | KMD is a packaged product: marketing site, shop, web installer, licence lock that phones a KMD server, update client. None of that belongs on NexxBuild's server. Headless removes the routes, disables the licence and installer middleware and the scheduled calls to KMD, redirects `/` to the login, and has its own tests |
| 3 | API base path `/api/v1` | the prompt's recommendation; the frontend client was changed to match |
| 4 | The frontend keeps `CONTENT_SOURCE=fixtures` by default | the live M4 site must not change. `api` is an explicit switch; with no API it fails loudly, never falls back to fixtures |
| 5 | Projects are imported **held back** | written permission (D-09, D-10, D-22) is not on record. The API serves a project only if `is_public`, dated in the past **and** `permission_recorded_at` is set |
| 6 | The homepage is not connected to the CMS | it is a static approved mockup; see `M5-HOMEPAGE-CMS-PLAN.md` |

## 2. What was built
**Backend (`backend/`, 1,000 source files copied, about 40 added or changed)**
- Migrations (additive, reversible, tested): service fields (tier, headline, intro, problems, deliverables, process steps, related services, call to action), project fields (category label, context, work, solution, outcomes, cover alt and size, permission and note), social SEO fields, technology logo/order/active, technology order and version label on the links, `redirects`, `publish_events`, site tagline, description, sales email, second phone.
- **Public API** (`routes/api.php`, `app/Http/Controllers/Api/V1`, `app/Http/Resources/V1`): `site`, `navigation`, `services`, `services/{slug}`, `projects`, `projects/{slug}`, `technologies`, `faqs`, `testimonials`, `sitemap`, `redirects`. Explicit allow-list serialisers, one definition of "visible" (`PublicContent`), pagination capped at 50, neutral 404, cache headers, throttle, GET only, no cookies. Contract: `API-CONTRACT.md`.
- **Admin:** services, projects and technologies screens carry the new fields; publish checks panel (blockers vs recommendations); the permission gate for projects; SEO and social fields with character counters; list editors for paragraphs, problems, deliverables, steps; cover size and alt filled from the media library; "mark content updated" is deliberate; an emptied search field is really cleared (the old code could not clear one). Sign-in page rebranded and reduced to the team sign-in.
- **Publishing:** `FrontendRevalidator` batches tags and sends one HMAC-signed request per save (`x-nexxbuild-signature`, timestamp within 5 minutes); the secret is never stored, logged or sent in clear; a failure is recorded and never loses the content. Slug changes create 301 redirects (`Redirect` validates: internal paths only, no loops, one-hop chains).
- **Content import:** `frontend/scripts/export-content.mjs` exports the frontend's verified fixtures; `php artisan nexxbuild:import-content` loads them (repeatable). No contact detail, address, hours or social profile is invented.
- **Operations:** `php artisan cms:provision` creates the first Super Admin (password shown once, never written); the database seeder no longer creates KMD content or the KMD founder's account in headless mode.

**Frontend**
- `src/lib/content/api-source.ts`: pages the list endpoints, validates every record with the canonical schemas, drops a malformed record and the references to it (strict mode fails instead), tags the requests for revalidation. `repository.ts` builds API content per request so revalidation works.
- The two overlapping schema sets were reconciled: `src/lib/api/schemas.ts` keeps only transport types.
- Real API output is recorded as test fixtures, and the site was built from the API and from fixtures with 16 of 16 pages identical.

## 3. Findings that change the plan (read these)
1. **Sign-in needs email.** Every admin sign-in sends a one-time code. With no working outgoing mail nobody can sign in, and none of this was bypassed. The sender is `enquiries@nexxbuild.org` (owner decision 2026-10-29); its SMTP login is a deployment prerequisite.
2. **The inherited admin is bigger than NexxBuild.** The menu still offers Clients, Team, Commerce, Pricing, Communications, Platform, KMD-style Homepage and more, and the accent colour is KMD's amber. They work and are permission-gated, but most are out of scope. Hiding them and restyling the admin to the NexxBuild palette is a clear, separable next step; it was not done here.
3. **The Homepage admin screen edits a KMD layout that nothing renders.** Do not use it.
4. **`main` has 13 failing browser tests that M5 did not cause** (proved by running them without M5): a nav link to `/about` (no page, its prefetch never finishes), a footer flag `<title>` clash, and stale expectations. A small follow-up fixes them.
5. **My last two contact tweaks were not on `main`.** The placeholder fix was re-applied (`4aeae22`); the icon ring was dropped on purpose because `main` chose a single chat icon.
6. **Brand-use terms for technology logos (D-21)** and **client permission (D-09, D-10, D-22)** are unchanged and still gate publishing.

## 4. Not done
- Homepage control (plan written). Redirects are served by the API but the frontend does not apply them yet.
- Posts, CMS pages and the enquiry endpoint (M6). Enquiry statistics on the dashboard (none exist to show).
- Restyle and trim of the admin (finding 2); a light-theme check of the admin; real-device tests.
- Installation on the VPS, admin hostname, DNS, backups (`M5-DEPLOYMENT-PLAN.md`).
- 21st.dev, Magic UI and rea tools were still unavailable in this session; the design skills were not run for the admin because the new screens reuse KMD's own components and tokens. They were checked by eye in a real browser.
- Not tested on MySQL.

## 5. Decisions needed from the owner
1. Finish the final review of `M5-DEPLOYMENT-PLAN.md` (approved in principle 2026-10-29). Decided: admin host `admin.nexxbuild.org`, sign-in mailbox `enquiries@nexxbuild.org`. Still needed: its SMTP login and where backups go.
2. Record permission for each project in the admin (or confirm the chat instruction is enough, then run the import with `--approve-projects`).
3. Say whether to restyle and trim the admin before launch.
4. Merge `feature/m5-laravel-cms` into `main`? It adds `backend/` and the frontend adapter (default behaviour unchanged).
