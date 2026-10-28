# M3-IMPLEMENTATION-HANDOFF

M3 is the full homepage. It is **not authorised** until the project manager approves it. This is what M3 builds on, in the order recommended.

## Start from
`frontend/` on branch `m2-frontend-foundation`. Read `M2-ARCHITECTURE.md` first. Use the tokens, primitives and motion vocabulary; do not add raw hex colours (technology brand colours excepted).

## Port list (from `design/m1/direction-a/index.html`)
| # | Section | M2 state | M3 work |
|---|---|---|---|
| 1 | Site opener (glyph matrix, icon slide-in, bouncing wordmark, curtain) | Not built | Build as a client component. Bounce is the **only** permitted bounce. Must never block content: skippable by click/Esc, honour reduced motion, failsafe timeout (mockup uses 7 s), content present in the HTML underneath |
| 2 | Announcement bar | Done | none |
| 3 | Header, menu, theme toggle, back to top | Done | Add the nav entries for the new sections as they appear (`config/navigation.ts`) |
| 4 | Hero + tile stack | Done (representative) | Pixel-compare with the mockup at 390/1440 |
| 5 | Product strip (screenshot marquee) | Not built (`Marquee` primitive exists) | Four screenshots in 16:10 frames, phone screens at natural aspect. **Gate on publication permission** (D-09, D-22); until recorded, render only under the "Development preview" badge or not at all |
| 6 | Capability strip | Done | none |
| 7 | Tech globe (three.js, Qavero `hero-globe`) | Not built (`three` not installed) | Client component, dynamic import below the fold, `IntersectionObserver` pause, still frame under reduced motion, visible static fallback list of technologies (also for SEO/screen readers), drag with `touch-action: pan-y`. **Budget:** measure bundle (three is the largest dependency) and mobile frame cost before accepting; the mockup vendors three 0.165, use a current version. Alternative if too heavy: Magic UI Icon Cloud (candidate in `COMPONENT-SHORTLIST.md`) |
| 8 | Selected work (bento/grid + project-details peek) | Dev-fixture grid only | Real layout (7/5 asymmetric). Replace fixtures with CMS data in M4/M5 |
| 9 | Services | Bordered grid done | Optional bento variant from the mockup (spotlight hover); keep the grid if the bento adds weight without meaning |
| 10 | Process stepper | Not built | Seven steps from the mockup content or the approved four from `HOMEPAGE-CONTENT.md`: **owner to choose** (the mockup text came from KMD workflow content, marked C) |
| 11 | Testimonials wall | Not built | **Blocked by D-10/D-22.** Only two genuine reviews exist; do not repeat them to fill columns. Build the component, ship it hidden |
| 12 | Final CTA and footer ("Built Different.") | Done | none |
| 13 | Scroll-spy for new sections | Hook done, tolerant of missing ids | Add section ids |

## Must-fix acceptance criterion carried from M1: "Project details covered when focused"
**Finding (reproduced, with cause):** in `direction-a/index.html` the project-details popover (`.pk`) is `position: fixed` and its coordinates are computed **once, in the button's `focus` handler** (`place()`), before the browser scrolls the focused button into view. After that scroll the popover is no longer anchored to the button and can land on top of it (the scan found `div.hd`, the popover's header, covering the button at 1440 px: 4 of 45 focus stops). It is a genuine positioning bug, not a false positive; clicking never scrolls, which is why manual testing passed.
**Acceptance for M3:**
1. The popover re-positions on `scroll` and `resize` while open, and after the focus-induced scroll (or uses CSS anchor positioning / the Popover API so it follows its trigger).
2. It never overlaps its trigger: it flips above/below the trigger with a gap, at every viewport width.
3. The e2e test `every keyboard stop is on top and on screen when focused` stays green and is extended to open each popover and assert its rect does not intersect the trigger's rect.
4. Popover content is reachable by keyboard and screen reader (`role="dialog"` with focus handling, or a disclosure pattern), Escape closes it and returns focus.
Note that the M2 homepage shell has no popovers, and the same walk (with settled scroll, and with the scan's centre-scroll method) passes on it.

## Known issues M3 inherits
- Hue-family scan failure (technology logos keep their own brand colours): accepted, as in M1; D-21 brand-use terms still open.
- Font payload is **254 KB compressed** (the full variable file). Subset to Latin and convert to WOFF2 (OFL allows conversion; keep the licence file) and re-measure. Expected large win; not done in M2 because no subsetting tool is installed.
- First-party JS is about 224 KB gzip on the home page. Re-measure after adding the globe; set a budget before M3 starts.
- Windows/Firefox/Safari rendering and real-device behaviour are not verified (Firefox and WebKit were not installed; the owner's phone test of the final M2 build is pending).

## Data and content rules (unchanged)
Real projects only: Afrimall, Photonnic, Qavero, Cadence Storefront. Never Bizma or Cadence admin. No invented clients, numbers, reviews or photos. A section with no approved material is hidden, not padded (`CONTENT-STRATEGY.md`).

## Environment
`APP_ENV`, `SITE_URL`, `API_BASE_URL`, `API_TIMEOUT_MS`, `REVALIDATE_SECRET`, `SHOW_DEV_FIXTURES` (see `frontend/.env.example`). Production sets `SHOW_DEV_FIXTURES=false`.
