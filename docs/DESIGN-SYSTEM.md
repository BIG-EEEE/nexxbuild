# DESIGN-SYSTEM

Source of truth: the brand kit (`tokens/tokens.css`, `tokens.json`, `typography.json`) plus the Ohio structural decisions in `OHIO-REFERENCE.md`. Implemented tokens in the mockup are on `:root` in `design/m1/direction-a/index.html`.

## Principles
1. Brand tokens only. No new hues.
2. Signal Lime is a deliberate highlight: announcement bar, one headline word, the primary conversion button, numerals and top rules. Never on body text or large surfaces.
3. Space and hairlines before boxes. Shadows are not used. Depth comes from surface contrast.
4. One radius family: pill (controls), 14px (cards), 16px (buttons), 6px (small chips).
5. Dark is the default theme of the homepage (Ohio shell); light theme is supported and is the default for long-form pages.

## Colour (semantic, from tokens)
| Role | Dark | Light |
|---|---|---|
| bg | `#111A18` | `#FFFFFF` (owner decision: pure white; the brand canvas `#F7F8F2` is no longer used for the page background) |
| surface | `#18231F` | `#EDF1E8` |
| text | `#F7F8F2` | `#111A18` |
| muted | `#9FB0A7` | `#59665F` |
| primary | `#12A08E` | `#075E54` |
| accent | `#D5F36B` | `#D5F36B` on ink only; use `#6F930B` for text on light |
| line | `#2A3732` | `#DCE3D6` |
Rule: Signal Lime text on a light surface fails contrast; use Deep Teal or lime-deep there.

## Typography
| Role | Face | Weights | Status |
|---|---|---|---|
| Display | Clash Grotesk | 500, 600 | Files present in the owner's Downloads (Fontshare FFL). Not redistributable |
| Interface | Pilcrow Rounded | 400, 500, 600 | Same |
| Expressive | SlimKing | 400 | Files present; **no licence text supplied**. Owner states they hold the licence. Used only for the tagline at 24px and above |
Fallbacks: `'Helvetica Neue', Arial, system-ui` for display; `'Segoe UI', system-ui` for interface. Metric-matched fallbacks to be generated in M2 (`fallback.mjs`).
Scale (target 7 steps, from the brand clamp values): display 44 to 100, h1 36 to 64, h2 28 to 44, h3 22 to 28, body-lg 17 to 19, body 16, small 14. Tracking: -0.03em display, -0.02em h2, 0 body.
Font files are **never committed**. `design/m1/_fonts/` is gitignored.

## Layout
Container `min(88vw, 1320px)` (matches Ohio). 12-column grid, 20px gap. Section padding 128px desktop, 80px phone. Breakpoints 480/768/1024/1280/1536 (brand).

## Components
| Component | Spec |
|---|---|
| Announcement bar | 44px, lime, marquee, pauses under reduced motion |
| Header | Sticky at 12px. Round menu 54px, logo, pill nav (6px padding, 15px/500 links), buttons 54px |
| Mobile nav | Full-screen sheet from the menu button, focus trapped, close on Escape, links 24px |
| Buttons | Primary light (`text` on `bg`), accent (lime), secondary (surface + line). 54px high, 16px radius, leading round icon 38px. Active state: translateY(1px) scale .98. Label on one line |
| Links | Underline on hover, lime underline for inline body links |
| Cards (project) | 14px radius, 1px line, image top (object-fit cover, top aligned), 22px/24px padding, small uppercase category in lime |
| Service cell | Bordered grid, no inner cards, lime numeral |
| Testimonial card | 360px, surface, avatar initial, name and role |
| Form controls | 52px, 10px radius, visible label above, helper below, error below with icon, 4.5:1 minimum |
| Badges/pills | Pill radius, 12 to 13px |
| Accordion (FAQ) | Hairline rows, plus/minus icon, one open at a time optional |
| Breadcrumbs | 14px muted, current page not a link |
| Alerts | Surface with left border in teal (info) or amber (error, status words in text, not colour alone) |
| Tabs, dialogs | Only for the project filter and the mobile menu |
| Loading | Skeletons matching card shape |
| Empty | Short sentence plus the next action |
| Error | Inline in forms, `error.tsx` page for failures |

## States
Focus: 2px lime outline, 3px offset on dark; 2px teal on light. Hover: colour and background only, 200ms. Disabled: 50% opacity plus not-allowed cursor.

## Imagery
Real product screenshots, cropped top-aligned inside 16:10 frames. Phone screens shown at natural aspect. No stock photos, no invented client logos, no overlay pills on images (captions sit in a pill at the bottom-left of a card, which is the one exception).

## Motion
Durations 150 to 300ms for interface, loops 30 to 70s for ambient motion. Springs only for physical interactions. Everything respects `prefers-reduced-motion`; transparency respects `prefers-reduced-transparency` (blurred header becomes solid).

## Accessibility
Semantic landmarks, skip link, 24px minimum targets (buttons are 48 to 54px), keyboard path through nav, strip and cards, alt text on every image, contrast measured per pair, no content hidden until JavaScript runs.
