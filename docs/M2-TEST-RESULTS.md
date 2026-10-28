# M2-TEST-RESULTS

All results below were produced in this session on 2026-10-28 (Windows 11, Node 22.19, Chrome stable). Nothing is estimated. Where a check could not run, it says so.

## 1. Static quality (final run, after Prettier)
| Check | Command | Result |
|---|---|---|
| Type check | `npx tsc --noEmit` | **Pass**, 0 errors (`strict`, `noUncheckedIndexedAccess`) |
| Lint | `npx eslint .` | **Pass**, 0 errors, 0 warnings |
| Format | `npx prettier --check .` | **Pass** |
| Unit and component tests | `npx vitest run` | **30 passed**, 4 files |
| Production build | `next build` (also built on the VPS) | **Pass**; 10 routes, `/` and `/contact` static |
| End-to-end | `npx playwright test` (production standalone build, system Chrome) | **32 passed** (1.5 min, 3 workers) |

Honest notes:
- An earlier e2e run (after Prettier, default worker count) showed 6 failures with "browser context closed" while 32 Chrome processes were open. Re-running those 9 tests with 2 workers passed 9/9, and the config now caps workers at 3. This was Chrome crashing under load, not a product defect, but it shows the suite needs a lightly loaded machine.
- The first e2e run found 7 real failures, all fixed: header overflow of 2 px at 320 px (CTA too wide), menu focus not landing in the dialog (a `visibility` transition left it hidden for one frame), decorative footer text flagged by axe (now explicitly excluded with a documented reason), plus three test defects (timeout, ambiguous locator, measuring during smooth scroll).

## 2. What the tests cover
**Unit/component (30):** URL policy (lowercase, no trailing slash, absolute canonical); indexing policy (only production indexable; noindex pages stay noindex); sitemap source (live and indexable routes only, planned and noindex routes never listed); structured data (no address/phone/rating/review/sameAs/email; breadcrumb order; `</script>` escaping); revalidate signing (valid, wrong secret, tampered body, missing/invalid signature, stale timestamp, unknown tags); API client (not configured, anonymous request to `/api/public`, HTTP error envelope, schema mismatch, network failure); Button (type, disabled, link); ThemeToggle (starts dark, switches to light, persists, still works when storage throws); PauseControl; MobileMenu (inert while closed, scroll lock, Escape, focus return, Tab wrap); FormField (label/helper/error wiring, `role=alert`); empty and error states.

**End-to-end (32), against the production build:**
- Theme: dark on first visit even when the system prefers light; light persists across reload and is applied before first paint (`data-theme` read at `DOMContentLoaded`; body background `rgb(255,255,255)`); works with storage blocked.
- Responsive: no horizontal overflow at 320, 375, 768, 1024, 1440 px, on `/`, `/contact` and a 404, in **both** themes (30 assertions).
- Accessibility: axe-core with `wcag2a, wcag2aa, wcag21a, wcag21aa, wcag22aa` on `/` and `/contact`, both themes: **0 violations** (the decorative footer watermark is excluded: WCAG 1.4.3 exempts pure decoration, it is `aria-hidden` and duplicates text shown elsewhere).
- Keyboard: skip link to `#main`; menu opens, focus enters, Escape closes and returns focus, body scroll locks and unlocks; closed menu is `inert` and hidden; scroll-spy sets `aria-current`; **every focus stop is on top and on screen** after smooth scrolling settles (40 Tab presses).
- Motion: pause control sets `html[data-motion=paused]` and the marquee reports `paused`; with `prefers-reduced-motion` the loops are `none` and no reveal element is below full opacity; content is visible with JavaScript disabled.
- SEO: title, canonical, `robots` meta (`index, follow` on `/`, `noindex, nofollow` on `/contact`), `og:image`, `twitter:card`, JSON-LD parses to exactly `Organization` + `WebSite` with no forbidden fields; exactly one `h1` and no skipped levels; `robots.txt` and `sitemap.xml` correct (sitemap lists only the homepage); 404 status with recovery link; `/api/health` 200; `/api/revalidate` 503 without a secret; production hides the dev fixtures.
- Security: no `REVALIDATE_SECRET`/`API_BASE_URL` in any shipped static JS; `X-Content-Type-Options`, `Referrer-Policy` set; no `X-Powered-By`.

## 3. Page scan and cross-platform matrix (web-designer tooling)
Scan of the **live VPS** at 390, 768 and 1440 px:
- **1 FAIL, accepted:** 5 saturated hue families, caused by the technology logos' own brand colours (same accepted item as M1; brand-use terms open under D-21).
- Warnings answered: "12 icons in tinted rounded squares" (five capability icons are outlined circles and the rest are tile logos; deliberate Ohio pattern), "pill above the headline" (deliberate Direction A pattern, the pill carries the descriptor).
Matrix against the live URL: windows-125, windows-150, windows-high-contrast, linux, mac, android, 320 px reflow, reduced motion, translation-length stress (desktop and phone): **0 fail, 0 warn** each. **Firefox, Safari and iPhone/WebKit were skipped** (engines not installed); they are unverified.
Visual review: dark and light screenshots at 390 and 1440 px were opened and checked; layout matches Direction A (hero, tiles, capability strip, services, fixture grid, footer).

## 4. Performance (measured, not scored)
Conditions: `http://168.231.112.55/` (Hostinger VPS, no TLS yet, no CDN), Chrome with mobile emulation 390x844 @2x, **no CPU or network throttling**, from the author's PC and ISP, median of 5 cold loads. Production build, dev fixtures hidden. These are lab numbers from one location, not field data.

| Metric | Median |
|---|---|
| TTFB | 412 ms |
| First Contentful Paint = LCP | 1096 ms |
| DOMContentLoaded / load | 873 ms / 1972 ms |
| Cumulative Layout Shift | **0** |
| Requests | 39 |
| HTML | 96 KB raw, 12.5 KB gzip |
| JavaScript (home, gzip, sum of chunks referenced by the HTML) | about 224 KB |
| CSS (raw) | 37 KB |
| Font (Bricolage Grotesque variable TTF) | 408 KB uncompressed **before** the Nginx fix; **254 KB** after enabling gzip for `font/ttf` (fixed during M2, deployed to the VPS) |
| Images | about 32 KB (brand SVGs only) |

Not measured: Lighthouse scores (the tool is not installed), INP, real devices, throttled mobile networks, TLS/HTTP2 behaviour, any location other than the author's.
Known follow-ups (in `M3-IMPLEMENTATION-HANDOFF.md`): subset the font to Latin and convert to WOFF2 (the largest single payload); set a JS budget before adding the globe.

## 5. Accessibility summary
Verified: semantic landmarks, skip link, visible focus (2 px ring, offset 3 px), keyboard operation of header, menu and controls, focus trap and return in the menu, `aria-current` scroll-spy, `aria-pressed` toggles, reduced-motion and pause control, 44 px minimum targets on mobile controls, axe 0 violations in both themes.
Not verified: real screen readers (NVDA, JAWS, VoiceOver, TalkBack), real forced-colors devices beyond Chrome emulation, 400% zoom and text-spacing overrides by hand, touch-target sizes on a physical phone.

## 6. M1 "Project details covered when focused": evidence and conclusion
- **On the M2 shell:** not applicable (no popovers); the focus-walk test passes.
- **On the original M1 mockup:** reproduced with the scan's exact method (focus, scroll the element to the viewport centre, `elementFromPoint` at its centre): **4 of 45 focus stops covered**, all "Project details" buttons, the covering element being `div.hd` inside the popover `.pk`. With natural scrolling (no forced centering) the same walk found 0 covered stops, which is why manual checks passed.
- **Cause:** a real positioning bug. `place()` computes the `position: fixed` popover coordinates once in the `focus` handler; the browser then scrolls the focused button into view; the popover is not repositioned and ends up over its trigger.
- **Disposition:** not a false positive; deferred to M3 where the component is rebuilt, with acceptance criteria in `M3-IMPLEMENTATION-HANDOFF.md`.
