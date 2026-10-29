# M4-IMPLEMENTATION-REPORT: Services and portfolio pages

> **Update, later on 2026-10-29: the owner instructed (in chat) that the homepage buttons link to the new pages and that the work be deployed.** Consequences, all done: (1) the four projects were switched from `review` to `published` (written client permission D-09 and the KMD credit D-22 are still not recorded, as with the homepage on 2026-10-28; to withdraw a project set it back to `review`); (2) the approved homepage file `frontend/public/m1/index.html` was edited **links only** (project titles to `/work/<slug>`, service titles to `/services/<slug>`, the work buttons and "See all work" to `/work`, footer service links and "Work"); no copy, markup structure or style changed; (3) `Start a project` buttons and the nav anchors were left alone (the enquiry form is a disabled foundation until M6); (4) the sections below that describe projects as hidden in production describe the mechanism, which still works and is unit-tested, but **no project is hidden now**; (5) deployment is recorded in section 15. Decision 1 and 2 in section 12 are therefore resolved by the owner's instruction.

Status (original, before that instruction): **built, tested and pushed to branch `m4-services-portfolio`; not merged, not deployed.** Awaiting owner review. Evidence is in `M4-TEST-RESULTS.md`; the content contract for the CMS is in `M5-CMS-HANDOFF.md`.

## 1. Objective
Turn the approved homepage into a multi-page site: a services overview, six service pages, a portfolio overview and one page per approved project, all fed by a typed content layer that the Laravel CMS can replace in M5 without any layout change. The approved M1 homepage must not change.

## 2. Starting state (found before any code was written)
- **Base:** `origin/main` at `7c6f4a1`. The branch `m4-services-portfolio` was created from it. My earlier branch `m2-frontend-foundation` (a React port of the homepage) is **not** the base: `main` has since taken a different route, serving the approved M1 mockup **verbatim as static HTML** from `frontend/public/m1`, through one rewrite in `next.config.ts` (`/` to `/m1/index.html`). The React header, footer and layout therefore wrap only the inner pages.
- **Homepage untouched:** `git diff origin/main -- frontend/public/m1 frontend/next.config.ts` is empty. `e2e/m4-production.spec.ts` asserts that `/` still serves the mockup.
- **Production:** `/srv/nexxbuild/current` pointed at release `20261029T024402Z` when checked (2026-10-29 02:45 UTC). Its tree has no `src/config/projects.ts`, consistent with `main`'s architecture, but **the release folder records no commit SHA, so I could not confirm which commit it was built from.** I did not touch production.
- **Stale tests on `main`:** `e2e/site.spec.ts` still tested the retired React homepage at `/`, so 19 of its tests failed on `main` before my work (the live `/` contains no skip link and no theme button). I retargeted them to `/services`, which renders in the same layout (see test results).
- **Lint on `main`:** `eslint .` failed on `main` because it scanned the vendored, minified `public/m1/vendor/three.module.min.js` (23 errors). I excluded `public/m1/**` in `eslint.config.mjs`.

## 3. Routes delivered
| Route | Rendering | Notes |
|---|---|---|
| `/services` | static | Hero, two groups (4 primary services, 2 supporting capabilities), related work (only when a project is visible), CTA |
| `/services/[slug]` (6) | static, `generateStaticParams` | Hero, problems, what is included, technology, 7-step process, related work, FAQ, related services, CTA |
| `/work` | static | Plain grid (no filter: four projects do not justify one). Holding page, not indexable, when no project is visible |
| `/work/[slug]` (4) | static | Hero, cover, the project, what was built, how it works, screens, technology, results (only if verified), related projects, CTA |
| Unknown slug, hidden or draft record | 404 | `notFound()`, the existing 404 page |

Service slugs follow `docs/SITEMAP.md` exactly. The route convention `/work/[slug]` follows the same document.

## 4. The publication safeguard (the most important decision)
Building the project pages and publishing them are separate. Every project record has `status: "review"`, because written client permission to show the screenshots (D-09) and the credit for KMD-built work (D-22) are **not recorded**. Statuses: `published` (public), `review` (complete, waiting for the owner), `draft` (never).

| Where | Published | Review | Draft |
|---|---|---|---|
| Production | visible | **404, no link, no card, no image, not in the sitemap, not in navigation** | hidden |
| Non-production with `CONTENT_PREVIEW=true` | visible | visible, with a "Preview only" notice, `noindex` | hidden |

`CONTENT_PREVIEW` is ignored when `APP_ENV=production` (unit-tested). To publish a project: record the permission in `M1-DECISIONS-AND-OPEN-QUESTIONS.md`, then change that one record's `status` to `"published"` in `src/content/projects.ts`. Nothing else changes: navigation, the footer, the sitemap, `/work` indexing and service-to-project links all follow the status.

**Consequence the owner should know:** in production today, `/work` is a short holding page and `Work` is absent from the header and footer, even though the approved homepage still shows the four projects. That mismatch is the owner's call to resolve (see section 12).

## 5. Components
**New (`src/components/content/`):** `PageHero`, `Breadcrumbs`, `SplitSection` and `WideSection`, `ServiceCard`, `ProjectCard`, `TechChips`, `FaqList` (native `<details>`), `ProcessList`, `PageCta`, `PreviewNotice`.
**Reused:** `Container`, `Heading`, `ButtonLink`, `ArrowIcon`, `Badge`, `EmptyState`, `JsonLd`, the layout, header, footer, theme toggle, announcement bar, tokens and `buildMetadata`.
**Changed:** `SiteHeader` (takes the items; marks the current page with `aria-current="page"` from the path), `SiteFooter` (real service links from the content layer), `layout.tsx` (computes whether Work is offered), `config/navigation.ts`, `config/routes.ts`, `app/sitemap.ts`, `lib/seo/jsonld.ts`, `lib/env.ts`.
No new design system, font or runtime dependency was added. Inner pages ship no three.js and no `motion` code beyond what the shared layout already loads.

## 6. Content model and access layer
- `src/lib/content/schema.ts`: Zod schemas and inferred types for `ServiceSummary`, `Service`, `ProjectSummary`, `Project`, media, SEO, technology and publication status.
- `src/lib/content/repository.ts`: `createContent(source, visibility)` returns `getServices`, `getServiceBySlug`, `getProjects`, `getProjectBySlug`, `getProjectsForService`, `getServicesForProject`, `getRelatedServices`, `getRelatedProjects`, `getTechnologies`, `getSitemapPaths`. `content()` binds it to the environment. Pages never import fixtures.
- `src/lib/content/visibility.ts`: the one rule for what may be shown.
- `src/content/`: fixtures (services, projects, technologies, shared process steps), separate from presentation.
- **Validation at the boundary, loud failure:** a bad slug, an image without alt text, a duplicate slug, or a project that lists an unknown service or technology throws at build time (tested).
- **One source for each relationship:** which services a project evidences is stored on the project only. A service's related projects, and a project's related projects (shared service), are derived, so relationships cannot contradict each other. Relationships resolve only to visible records, so a public page can never link to a hidden one.

## 7. Content decisions (no invention)
- Service copy states only what the four projects evidence. No price, timeline, statistic, guarantee, award or years of experience (a unit test scans for them). FAQ answers explain how scope and price are decided; they quote no figure.
- Project `outcomes` is empty for all four (no verified result), so no "Results" section renders. No project has an external link (none approved), so no "Visit" button renders. Afrimall has no `solution` text (nothing verifiable to say), so that section is absent: optional fields are genuinely optional.
- API and systems integration has **no related project**: the strategy marks "storefront payments" as unconfirmed (C). The page shows no related-work section rather than an inaccurate one.
- Process steps reuse the seven approved homepage steps verbatim.
- Grouping services into primary and supporting is an editorial choice of mine (see section 12).

## 8. SEO
Reuses `buildMetadata`: unique title and description per page (unit and e2e tested), absolute lowercase canonicals without a trailing slash, Open Graph and Twitter tags (cover image per project), robots from `APP_ENV` plus record status. Service pages emit `Service` and `BreadcrumbList`; project pages emit `CreativeWork` and `BreadcrumbList`. They reference the Organization already declared on the homepage by `@id`, so it is not duplicated. No price, rating, review, author, client, date or result is stated. The sitemap lists the homepage, `/services`, six services, and (only when visible) `/work` and project pages; nothing hidden, nothing outside production. `robots.txt` is unchanged.

## 9. Accessibility
Landmarks and one `h1` per page; breadcrumb `nav` with `aria-current`; each card has one link (stretched title link), so one tab stop; native `<details>` FAQ operable by keyboard; ordered list for the steps; decorative logos have empty alt, every other image has alt text; `aria-current="page"` in the header; external links (none today) announce a new tab. axe (WCAG 2.2 A/AA tags) reports no violations on all eight page types in both themes. The cards' hover motion collapses under `prefers-reduced-motion`.

## 10. Performance
Lab numbers only (local loopback server, production build, mobile emulation, no throttling, median of 5; see test results). Inner pages: LCP about 280 to 320 ms locally, CLS 0, about 160 KB JavaScript transferred, the full variable font (248 KB) is the largest asset. Images are 40 to 120 KB WebP with explicit dimensions, lazy below the fold and eager only for the first screen. Project images use `unoptimized` on purpose: the files are already WebP, and the standalone server then needs no image-optimiser dependency. **These are not VPS or field numbers and nothing here claims an improvement.**

## 11. Tests (summary; detail in `M4-TEST-RESULTS.md`)
TypeScript, ESLint and Prettier (M4 files) pass; production build passes; unit and component tests 67 of 67; end-to-end 51 passed in production mode plus 53 passed in preview mode. Not run: Firefox, Safari, real devices, screen readers, Lighthouse, any VPS measurement.

## 12. Decisions needed from the owner
1. **Publish the projects?** Record client permission (D-09) and the KMD credit (D-22), then flip each project to `published`. Until then production shows no project page.
2. **Connect the homepage to the new pages.** The approved mockup's service and project titles still link to `#services` and `#work`. I did not edit the homepage. Wiring them is a small `href` edit in `public/m1/index.html` (six service titles, four project titles) that needs your go-ahead because it touches the approved file.
3. **Consistency differences between the homepage and inner pages.** The header design matches. Differences: the homepage nav has six links (Services, Work, Stack, Process, Reviews, Contact) while inner pages have three; the homepage has a left theme rail and inner pages a header toggle; the homepage announcement bar still says "under one roof" (marked unconfirmed in `HOMEPAGE-CONTENT.md`) while inner pages omit it.
4. **Primary versus supporting services** (websites, e-commerce, custom software, mobile as primary; automation and integration as supporting) and the service copy: confirm or correct.
5. **Screenshots with third-party or personal content:** the Cadence screenshots show another company's branding and a promotional banner for "Larana, Inc.", and the storefront shows an order notice ("Adom I. just ordered...", a first name and initial). The Qavero screenshots show sample workspace data ("Abena Studio"). Confirm these may be shown.
6. D-21 (technology logo brand terms) and D-11 (contact email, phone, socials) remain open.

## 13. Deviations from the brief
- No category filter on `/work` (four projects). No `FAQPage` schema (low value, and only visible FAQs would qualify). No per-page Open Graph image beyond the project cover.
- Visual regression of the homepage is by **file identity** (the static mockup and its rewrite are unchanged, and a test confirms `/` serves it), not by pixel comparison.
- The brief's name for the milestone documents is followed (`M4-*`, `M5-CMS-HANDOFF`). No M4 brief file existed in the repo; the brief was supplied in the request.
- Skills and tools: web-designer (scan, screenshots), apple-design (motion principles), impeccable (context, then the mechanical detector on the changed UI: no findings), design-taste-frontend and ui-ux-pro-max were loaded but not run as generators because the approved design is authoritative and no redesign was requested. The 21st.dev, Magic UI and rea MCP tools were **not available to me in this session** (the servers are configured, but no tool was exposed; `magicui` failed to connect), so they were not called. The KMD Agency and Afrimall repositories are not in the GitHub account I can reach, so no design reference was taken from them. `app-designer` is for iPhone apps and does not apply to a website.

## 14. Commits (branch `m4-services-portfolio`, base `7c6f4a1`)
- `5825900` typed content model, visibility rules and fixtures
- `ce76d23` services and work pages, components, navigation, sitemap, JSON-LD
- `bdfb353` end-to-end tests, stale shell tests retargeted, lint ignore for vendored assets
- the documentation commit that adds this file

## 15. Deployment
**Deployed on 2026-10-29 at the owner's instruction**, with `deploy/scripts/deploy.sh` from committed code `20f128c` on branch `m4-services-portfolio` (not merged into `main`). New release `20261029T082538Z` is active at https://nexxbuild.org; the previous release `20261029T024402Z` is kept on the server for rollback (`deploy/scripts/rollback.sh`). The release script built on the server, passed its smoke test on a private port, swapped atomically and passed its health check. DNS, TLS, Nginx and the service unit were not touched. Server environment unchanged: `APP_ENV=production`, `CONTENT_PREVIEW` unset (off).

**`main` and production now differ**: production runs the branch, `main` does not contain M4. Merge the branch into `main` (a fast-forward: `main` has not moved since the branch was cut, `7c6f4a1`) before anyone deploys from `main`, or that deploy would remove M4.

## Update 2026-10-29 (later): 3D icons, real contact details, file attachment
- **3D icons:** 13 icons from 3dicons.co (CC0, free for commercial use, no attribution; credited in `frontend/public/3d/icons/LICENSE.txt`). Fetched through the site's own download (transparent PNG, "dynamic" pose, colour style) and converted to 400 px WebP with alpha, 11 to 23 KB each. The web renditions on the site have white backgrounds, so they were not used. Placed where they carry meaning: one per service on the service cards and in the service page hero, a cluster in the services and work heroes, a chat bubble on every closing call to action, small icons on related-service cards, and chat, letter and phone in the contact hero. Floating motion is decorative, carries the `nx-ambient` class (the pause control and `prefers-reduced-motion` stop it), and every icon is `aria-hidden` with empty alt text.
- **Contact page:** the hero icons were replaced with a chat bubble, a letter and a ringing phone; the word CONTACT is set vertically on the far right edge and fits inside the panel. New vital cards: Email (enquiries@nexxbuild.org, sales@nexxbuild.org), Contact (+233 59 193 2184, +233 53 562 5178) and Working hours with a pinging "Active" dot. **No opening hours were supplied, so the card states the status only, without hours; please send the hours.** The addresses and numbers also appear in the footer and as `email` and `telephone` in the Organization structured data. The homepage footer placeholder "hello@ (to confirm)" now links to enquiries@nexxbuild.org (link text only).
- **Attach a file (optional):** a drag-and-drop area over a real file input (keyboard and screen-reader operable), up to 5 files of 10 MB each, types PDF, Word, Excel, PowerPoint, images, ZIP and text, a remove button per file, refused files explained in words. The limits are my defaults; confirm them. Files are only held in the form: **sending is still switched off until M6**, and the form says to email or call meanwhile.
- **Decision D-11 (contact details):** email and phone are now supplied; postal address, hours and social profiles are still open.
- Tests: 77 unit (including the file drop and icon checks), 74 end-to-end in production mode and 53 in preview mode, all passing.
