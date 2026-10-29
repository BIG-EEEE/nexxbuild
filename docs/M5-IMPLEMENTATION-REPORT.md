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
2. **The inherited admin was bigger than NexxBuild, so it was trimmed (see section 6).** In headless mode every `/portal` page outside `App\Support\Cms\Modules` answers 404 for everyone, including licensing, platform, commerce, clients, pricing, the client portal, blog, pages, forms and analytics. The sidebar offers only the CMS pages.
3. **The KMD Homepage admin screen is switched off** (404): it edited a layout nothing renders.
4. **`main` has 13 failing browser tests that M5 did not cause** (proved by running them without M5): a nav link to `/about` (no page, its prefetch never finishes), a footer flag `<title>` clash, and stale expectations. A small follow-up fixes them.
5. **My last two contact tweaks were not on `main`.** The placeholder fix was re-applied (`4aeae22`); the icon ring was dropped on purpose because `main` chose a single chat icon.
6. **Brand-use terms for technology logos (D-21)** and **client permission (D-09, D-10, D-22)** are unchanged and still gate publishing.

## 4. Not done
- Homepage control (plan written). Redirects are served by the API but the frontend does not apply them yet.
- Posts, CMS pages and the enquiry endpoint (M6). Enquiry statistics on the dashboard (none exist to show).
- A real-phone check of the admin; screen-reader testing of the admin; the admin on MySQL;
- Installation on the VPS, admin hostname, DNS, backups (`M5-DEPLOYMENT-PLAN.md`).
- 21st.dev, Magic UI and rea tools were still unavailable in this session; the design skills were not run for the admin because the new screens reuse KMD's own components and tokens. They were checked by eye in a real browser.
- Not tested on MySQL.

## 5. Decisions needed from the owner
1. Finish the final review of `M5-DEPLOYMENT-PLAN.md` (approved in principle 2026-10-29). Decided: admin host `admin.nexxbuild.org`, sign-in mailbox `enquiries@nexxbuild.org`. Still needed: its SMTP login and where backups go.
2. Record permission for each project in the admin (or confirm the chat instruction is enough, then run the import with `--approve-projects`).
3. ~~Restyle and trim the admin~~: done (section 6).
4. Merge `feature/m5-laravel-cms` into `main`? It adds `backend/` and the frontend adapter (default behaviour unchanged).
## 6. Follow-up (2026-10-29): permissions, brand, trimmed modules, dashboard
Requested by the owner after the first review; verified in `M5-TEST-RESULTS.md`.
- **Project permissions are recorded individually and none is recorded yet.** Each project has its own permission switch and a required note (who approved, where). The four projects stay **held back** (not on the website through the CMS) until someone supplies that for each one. The chat instruction to publish them is not treated as verification. The admin and the dashboard list each held-back project with its reasons. Services were already on the approved homepage and stay published.
- **Brand:** the admin now uses the NexxBuild palette (Deep Teal, Signal Lime, Ink, Warm Canvas), Bricolage Grotesque (SIL OFL, self-hosted), the NexxBuild logo (theme-aware), favicon, email theme and sign-in page. Dark is the default; light is a full alternate. KMD's font (Parkinsans), its amber colour and its logo text are gone from the admin.
- **KMD modules switched off, not just hidden:** global middleware `RestrictToCmsModules` plus the single allow-list `App\Support\Cms\Modules`. Licensing, installer, platform, commerce, orders, pricing, clients, inquiries, forms, blog, pages, analytics, the client portal, global search and notifications return 404 to everyone, including a Super Admin and including a wrong-method request. A test lists each page. To bring one back (for example Inquiries and Forms in M6), add its pattern, a test and a sidebar entry.
- **NexxBuild dashboard:** counts of services, live and held-back projects, technologies, FAQs and testimonials; why each project is held back; recent edits; whether the website refresh link works and the last results; a warning when sign-in email is not set up. Only real counts; no enquiry or business statistics.
- **Redirects screen:** add, switch off and remove redirects, with the same safety checks as the model (internal paths only, no loops).
- **Portfolio list** now shows "On the website" or "Held back: <reason>" instead of KMD's public/private flag, and its View link points at the real website.
