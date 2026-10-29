# M5 test results (2026-10-29, local machine, Windows, PHP 8.3.36, Node 22.19)

Everything below was run on the developer's machine. **Nothing was run on the VPS and nothing was deployed.** Results are copied from the runs, not estimated.

## Backend (Laravel, PHPUnit, in-memory SQLite)
| Run | Tests | Passed | Failed | Skipped | Assertions |
|---|---|---|---|---|---|
| Whole suite, final (after the brand, dashboard and module changes) | **1,133** | **1,130** | **0** | 3 | 4,746 |

The suite is KMD's own (about 1,040 tests, carried over) plus 88 new tests:
- `tests/Feature/Api/PublicApiTest.php` (23): visibility rules, exact field lists, private-field leakage, neutral 404, pagination limits, cache headers, no cookies, GET only, images, filters.
- `tests/Feature/Api/PublishingTest.php` (20): signed revalidation, secret never stored or sent, failure recording, redirect safety (open redirects, loops), slug-change redirects, content import (repeatable, projects held back, no invented contact details), migration roll back and forward.
- `tests/Feature/HeadlessModeTest.php` (11): the KMD marketing site, shop, installer and webhooks are not routable; no licence lock; nothing scheduled that calls KMD servers; seeding creates no KMD content or default account; provisioning works once and refuses weak passwords.
- `tests/Feature/Admin/CmsModulesTest.php` (13): every KMD module (licensing, platform, commerce, orders, pricing, clients, inquiries, forms, blog, pages, analytics, client portal, search, notifications) answers 404 for a Super Admin, for a guest, and for a wrong-method request; the CMS pages still load; the module list matches the pages; path tricks (`..`, `//`, backslash) are refused; the dashboard shows only real counts and says why each project is held back; an empty site shows zeros, not invented numbers; the redirects screen refuses unsafe and looping rules and a duplicate source.
- `tests/Feature/Admin/CmsPublishingAdminTest.php` (21): authorisation, publish gate, permission gate, technology order and labels, clearing search fields, content-updated date, redirect on slug change, cover metadata from the media library, technology logo paths.

**The security tests were checked by breaking the code on purpose.** Removing the permission condition made the visibility test fail; adding `budget` to the project payload made two tests fail; both pass again once restored.

Changes to KMD's own tests (8 failed after the NexxBuild defaults replaced the KMD defaults): `SiteSettingAdminTest` now expects the NexxBuild default name; `ServerSeoTest`, `LlmsTest`, `ContentCacheTest` now set the brand they assert explicitly (they test the SEO engine, not the defaults); `DemoContentSeedTest` no longer demands KMD marketing images that were deliberately not copied. No assertion was removed.

Not covered: the 3 skipped tests are KMD's own. MySQL was not used; SQLite was. The tests that need Vite need a built `public/build`.

## Frontend
| Check | Result |
|---|---|
| `tsc --noEmit` | clean |
| ESLint | 0 errors, 1 warning (unused `_options` in `src/config/navigation.ts`, from `main`) |
| Vitest | **90 passed** (9 files), including 11 new API-source tests |
| Prettier | not clean: pre-existing files from `main` (listed by `prettier --check`); the files M5 added are clean |
| Playwright (production mode) | 61 passed, 53 skipped (preview-only), **13 failed** |

**The 13 browser failures are not caused by M5.** The same 13 fail, identically, when the M5 frontend changes are stashed and the suite is run on plain `main` code (61 passed, 53 skipped, 13 failed). Causes, all from changes made on `main` after the tests were written:
1. 7 tests: `page.locator("title")` now matches the `<title>` of the new footer flag SVGs (Ghana, United States, ...). The fix is `head title` in the spec.
2. 1 test: the nav now has "About us" where the test expects "Work".
3. 1 test: the contact hero now has one chat icon, the test expects three.
4. 1 test: the homepage now has 7 links to `/contact`, the test expects 5.
5. 3 tests (two axe checks and the "no server config in the client bundle" check) time out waiting for the network to go idle: the "About us" link's page `/about` does not exist and its prefetch request never completes. Giving that link `prefetch={false}`, or building the page, clears them.
These are `main` problems to fix in a small follow-up; they were left alone to keep M5 to its scope.

## Content parity (the strongest check)
The frontend was built twice, once from the fixtures and once from the real Laravel API (headless mode, imported content): **16 of 16 pages are identical** (home, `/services`, six service pages, `/work`, four project pages, `/contact`, `sitemap.xml`, `robots.txt`) once Next's build-specific flight data is ignored. The test `src/lib/content/api-source.test.ts` repeats this against recorded API output, for services, projects, relationships and the sitemap. This check found and fixed one real bug: technology order was alphabetical instead of the editor's order.

## Browser check of the admin
Signed in through the real login and emailed-code flow on a throwaway local database and looked at: sign-in, dashboard, services list, service editor (1440 and 390 px), projects, project editor, technologies. The service editor shows the imported content, the publish checks, the search-text counters and has no horizontal overflow at 390 px. One console 404 (a missing static file) was not traced. After the brand and trimming work the admin was checked again in a real browser, dark and light: sign-in, dashboard, portfolio, service editor, redirects, technologies, and the dashboard at 390 px. The sidebar lists only the NexxBuild pages; the body font is Bricolage Grotesque; no horizontal overflow at 390 px; no console errors or failed requests. **Not tested:** a real phone, Firefox, Safari, screen readers, the admin on slow connections, colour contrast measured with a tool (the token pairs were chosen for WCAG AA, not measured).

## Not measured
API response time, query counts and index use were not measured (the data set is a few records). Core Web Vitals were not measured. Memory use on the VPS is an estimate (see `M5-DEPLOYMENT-PLAN.md`).
