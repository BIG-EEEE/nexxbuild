# M4-TEST-RESULTS

All results were produced on 2026-10-29 on the author's Windows 11 machine (Node 22.19, system Chrome) from branch `m4-services-portfolio` (code at `bdfb353`). Nothing is estimated. Where a check was not run, it says so.

> **Update, later on 2026-10-29:** after the owner approved linking the homepage and deploying, the four projects became `published` and the homepage links were rewired. The suites were re-run on the final code: **unit and component 69 passed; end-to-end production mode 55 passed (53 preview-only skipped); end-to-end preview mode 53 passed.** The production spec now asserts the public state (four projects public and indexable, Work in the nav, sitemap with 6 services and 4 projects, homepage links lead to the new pages and clicking them navigates). The hiding of an unapproved project is no longer exercised end to end (nothing is hidden); it is covered by unit tests with a held-back fixture source. The figures in section 2 describe the earlier run where the projects were hidden, and that run's production-mode checks passed too.

## 1. Commands and outcomes
| Check | Command | Result |
|---|---|---|
| Type check | `npx tsc --noEmit` | **Pass**, 0 errors (`strict`, `noUncheckedIndexedAccess`) |
| Lint | `npx eslint .` | **Pass**, 0 errors, 0 warnings (after excluding `public/m1/**`, see below) |
| Format | `npx prettier --check` on every M4 file | **Pass**. The other files Prettier flags are untouched files whose Windows working copy has CRLF endings (the repository content is LF); not an M4 change |
| Unit and component | `npx vitest run` | **67 passed**, 6 files (30 existing + 37 new) |
| Production build | `next build` (run by Playwright and by hand, in production and preview modes) | **Pass**: 22 static pages, including 6 service and 4 project pages |
| End-to-end, production mode | `npx playwright test` | **51 passed**, 53 skipped (the skipped ones are preview-only by design) |
| End-to-end, preview mode | `E2E_MODE=preview npx playwright test e2e/m4-preview.spec.ts` | **53 passed** |
| Impeccable detector | `impeccable detect --json` on the new components and pages | No findings |
| Page scan (web-designer `shoot.mjs`) | `/services` at 390 and 1440 | No FAIL (mechanical tells), 24 boxes, no card-grid or hue-family warnings |

Two honest notes on this table:
- **`eslint .` failed on `main` before my work**: it scanned the vendored minified `public/m1/vendor/three.module.min.js` (23 errors, 1446 warnings). I added `public/m1/**` to `globalIgnores`. That file is third-party and part of the approved static homepage.
- **19 tests in `e2e/site.spec.ts` failed on `main` before my work.** They targeted the retired React homepage at `/`; `main` now serves the static mockup there (the live `/` has no skip link and no theme button, checked with `curl`). I did not re-run the old suite on a clean `main` checkout: my attempt used a git worktree and the Turbopack build failed under a `node_modules` junction, so the "failed before my change" statement rests on that evidence, not on a clean run. I retargeted those tests to `/services` (same layout), removed the scroll-spy test (the header now marks the current page by path), rewrote the home-metadata and sitemap tests for the new truth, and removed the "production hides development fixtures" test (it asserted the old shell). All 30 tests in that file now pass.

## 2. What the tests cover
**Unit and component (37 new):** the visibility rule (published always visible; review only in a non-production preview; preview flag powerless in production; draft never); fixtures validate, are internally consistent, contain exactly the six services and four projects, never mention Bizma or a Cadence admin, are all `review`, contain no percentage, currency, guarantee or award wording, and have unique SEO titles and descriptions; the slug rule; the content layer in production (six services in order, no project, unknown slugs return null, no project in the sitemap source) and in preview (four projects in order, relationships derived only from projects, related projects only through a shared service, technologies with labels); validation failures (bad slug, missing alt text, unknown service, duplicate slug); sparse records (no cover, no screenshots, no external URL); published versus draft in every environment; Service and CreativeWork JSON-LD claim no price, rating, author, client or date; navigation offers Work only when a project is visible; breadcrumbs, service card (one link, no image), project card (one link, no broken image without a cover, long title wraps), technology chips (decorative logos have empty alt), FAQ (native disclosure) and the preview notice.

**End-to-end, production mode (21 new):** `/services` lists six services linking to their pages in two groups; no project section, image or link anywhere; six service pages (one `h1`, breadcrumb, unique title, canonical, `index, follow`, no `/work/` link, a link to `/contact`); all titles and descriptions differ; API integration shows no related work; Service and BreadcrumbList JSON-LD with no invented fields; `/work` is a holding page and `noindex`; all four `/work/<slug>` return **404** with the recovery link; unknown service and project slugs return 404; navigation and footer omit Work and list the six services; the sitemap contains the homepage, `/services` and the six services and nothing under `/work`, no uppercase and no trailing slashes; `robots.txt` unchanged in policy; **`/` still serves the approved mockup** ("Selected work" and "One partner. Six capabilities." headings, no React skip link).

**End-to-end, preview mode (53):** four projects listed, each linking to its page, marked "Preview only", never Bizma or a Cadence admin; preview pages `noindex`, sitemap empty and robots disallow outside production; each project page: one `h1`, breadcrumb, notice, every image has alt text and really loads, canonical, CreativeWork JSON-LD without author or result, no Results section, no external link; project to service and service to project relationships exact in both directions, API integration has no project; related projects only through a shared service; the cover is not repeated as the first screenshot; a very long title does not overflow at 360 px; the FAQ opens with Enter and closes with Space; seven process steps in an ordered list; card, breadcrumb, back and forward navigation; header marks the current section; every contact CTA reaches `/contact`; the phone menu offers the new pages and closes with Escape; theme is dark by default and light persists across navigation; hover motion collapses under reduced motion; **axe with WCAG 2.2 A/AA tags: zero violations on all eight page types in dark and light** (16 runs); **no horizontal overflow at 360, 390, 430, 768, 1024 and 1440 px on all eight pages in both themes** (96 checks); a 45-stop keyboard walk on a project page where every stop is on top and on screen; card links show a visible focus ring.

## 3. Defects found by testing and fixed
- Visual review: the services overview reused the same project screenshot on three cards (removed images from service cards); the project cover repeated as the first screenshot (now filtered); the service CTA read "Start a e-commerce and marketplaces project" (new neutral wording).
- Test defects (not product defects): JSON-LD arrays not flattened; a phone-menu locator that matched two links; reduced-motion duration is `0.01ms`, not `0`; a focus-walk helper that scrolled by script and produced a false failure (replaced by the settled-scroll walk the existing suite uses); lazy images unloaded when a screenshot was taken too early (all images load, checked).

## 4. Responsive and visual QA
- **Automated:** the overflow checks above (six widths, both themes, eight pages).
- **By eye:** I opened and checked full-page screenshots at 1440 px and 390 px: `/services` (dark, light), `/services/ecommerce-development` (dark), `/services/mobile-app-development` (light), `/work/qavero` (dark), `/work/photonnic` (dark, 390), plus the first screen of `/services` at both widths. I did **not** open a screenshot for every page, width and theme combination; 360, 430, 768 and 1024 px were checked by the overflow test only, not by eye.
- **Homepage fidelity:** verified by file identity (`frontend/public/m1` and `next.config.ts` have zero changes against `origin/main`) and by a test that `/` serves the mockup. There was **no pixel comparison** against the M1 screenshots because nothing in the homepage changed. The inner-page header was compared with the homepage header by eye at 1440 and 390 px: the same design; differences are listed in the report, section 12.
- Screenshots are in the session scratchpad, not committed (no baseline images were committed; new-page baselines should be set after the owner approves the design).

## 5. Performance (lab, local)
Conditions: production build served by `node .next/standalone/server.js` on `127.0.0.1` (no Nginx, no TLS, no CDN), Chrome with mobile emulation 390x844 at 2x, **no CPU or network throttling**, a cold context per run, median of 5, on the author's PC. These are not VPS numbers and not field data.

| Page | TTFB | LCP | CLS | Requests | HTML | JS | Images | Font |
|---|---|---|---|---|---|---|---|---|
| `/` (approved mockup, unchanged) | 12 ms | 556 ms | 0 | 36 | 23 KB | n/a (three.js deferred) | 363 KB | 248 KB |
| `/services` | 11 ms | 280 ms | 0 | 28 | 11 KB | 160 KB | 6 KB | 248 KB |
| `/services/ecommerce-development` | 10 ms | 308 ms | 0 | 24 | 14 KB | 160 KB | 6 KB | 248 KB |
| `/work` (preview) | 14 ms | 308 ms | 0 | 31 | 13 KB | 160 KB | 222 KB | 248 KB |
| `/work/qavero` (preview) | 13 ms | 324 ms | 0 | 28 | 14 KB | 160 KB | 85 KB | 248 KB |
| `/work/photonnic` (preview) | 17 ms | 308 ms | 0 | 28 | 13 KB | 160 KB | 174 KB | 248 KB |

Inner-page HTML does not mention three.js, so the globe stays on the homepage. The full variable font is the largest asset (known follow-up: subset to Latin WOFF2). **Not measured:** Lighthouse (not installed), INP, throttled mobile, the VPS, any other location, field data.

## 6. Not performed
Firefox and Safari/WebKit; real phones; screen readers (NVDA, JAWS, VoiceOver, TalkBack); 400% zoom and text-spacing overrides by hand; Lighthouse; any measurement on the VPS; a clean-checkout re-run of the old shell tests on `main`; pixel comparison of the homepage; a link-checker over the deployed site; any production deployment or production smoke test of the new routes (they do not exist in production).

## 7. Live verification after deployment (2026-10-29, release 20261029T082538Z)
- **HTTP:** `/`, `/services`, two service pages, `/work` and all four project pages return 200; unknown service and project slugs 404; `/contact`, `/api/health`, `/robots.txt`, `/sitemap.xml` 200.
- **Sitemap:** 13 URLs: the homepage, `/services`, `/work`, six services, four projects. All absolute, lowercase, no trailing slash.
- **Metadata:** project pages are `index, follow` in production.
- **Homepage links:** the live homepage contains the new links (four project titles, six service titles, five `/work` links, footer service links). In a real Chrome at 1440 and 390 px: clicking a project title reached `/work/qavero` (h1 "Qavero", no horizontal overflow, no console errors), Back returned, clicking a service title reached `/services/mobile-app-development`.
- **Images:** on `/services`, `/work` and the four project pages every visible image loaded (0 broken of 64).
- **Not done:** no live performance measurement, Firefox or Safari, or real phone check.
