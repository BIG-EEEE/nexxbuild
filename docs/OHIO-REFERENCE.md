# OHIO-REFERENCE: what we are matching, and how

Owner decision (M1): the NexxBuild homepage follows the shell and rhythm of the Ohio theme demo (https://ohio.clbthemes.com/), re-expressed in the NexxBuild brand. Sources: the live demo inspected in Chrome on 2026-10-28, and the theme package `themeforest-25193838-ohio-creative-wordpress-theme-3.7.8.zip` (theme code is GPL v2 per its `style.css`; demo imagery and bundled premium plugins have separate terms, and the owner states they hold the licence). We replicate **structure, proportions and interaction patterns**. We do not copy its images, copy text or branding.

## What the demo does (observed)

| Element | Observed behaviour | NexxBuild treatment |
|---|---|---|
| Announcement bar | Full-width marquee strip at the very top, lime `rgb(209,244,112)`, bold lead phrase with a small circular arrow icon | Same position, **Signal Lime `#D5F36B`** (a near match, so the brand colour already fits). Content is a truthful positioning line, not an offer |
| Header | Floating, `position: fixed`, ~77px tall. Left: round menu button (opens full-screen menu). Logo beside it. Centre: pill-shaped nav container with dropdown items. Right: wishlist, price, cart | Round menu button, NexxBuild logo, centre pill nav (Services, Work, Stack, Process, About, Insights), right: secondary "Our work" and primary "Start a project". No cart or wishlist |
| Left furniture | Vertical pill toggle for light/dark theme | Kept, wired to the `data-theme` token set |
| Right furniture | Vertical text "Follow us - Fb. / Be." | Kept as quiet vertical social label |
| Bottom-left | Search button plus "BUY" pill | Search button only, in M2 or later. No purchase pill |
| Hero | Centred two-line headline in a light display face on near-black, small "New" pill above, one primary and one secondary button, small supporting line | Same composition. Headline "We build what's next for your business." with `business.` in lime |
| Hero visual | A **centre-focused slider of full demo pages**: large centre frame, neighbouring frames cropped at the sides, auto-advancing (Ohio's `clb-slider`) | A continuous strip of real product screenshots (Afrimall, Cadence Storefront, Photonnic, Qavero) that pauses on hover |
| Feature strip | Five outlined icons with two-line labels, hairline separators | Five capability items in the same pattern |
| Trusted-by block | Large centred heading, supporting line, logo/metric rows | Replaced by "What clients say" until we have verified logos and metrics |
| Cursor | Custom circle cursor | **Not ported.** Custom cursors hurt accessibility and performance |
| Scroll effects | AOS-style reveals, Isotope filtering grids, tilt cards, typed text | Reveals and filtering allowed later via Motion. Typed text and tilt only if they serve content |

## Measured tokens (computed styles on the live page)

| Token | Ohio value | Use for NexxBuild |
|---|---|---|
| `--clb-container-width` | `88vw` | Content width `min(88vw, 1320px)` |
| `--clb-border-radius` | `14px` | Cards use `14px` (brand token `--nx-radius-md` is 10px, so a documented override: cards 14px, buttons 16px) |
| `--clb-button-border-radius` | `16px` | Buttons 16px |
| `--clb-header-height` | `12vh` | Header row 54px controls inside a sticky wrapper, 12px from top |
| Body | Inter 16.8px, -0.01em | Replaced by Pilcrow Rounded 16px (brand) |
| Accent | `#d91842` | Replaced by Signal Lime and Deep Teal (brand) |
| Dark surface | near `#111013` | Replaced by Ink `#111A18` and surface `#18231F` (brand) |

## Component and script inventory (theme package)

- Layout engine: Elementor/WPBakery output, enhanced by `assets/js/main.js` and `jquery.clb-slider.js`.
- Libraries: AOS (reveal), Isotope (grid filtering), `jquery.tilt` (tilt cards), `jquery.mega-menu` (menu), Typed.js, Select2, countdown, compare.
- Menu parts: `parts/headers/*`, `inc/menu/*`.
- Ohio's WordPress and PHP code has no role in a Next.js build. We port the **design decisions** only.

## Not ported, on purpose
Custom cursor, WooCommerce chrome (cart, wishlist, price), demo imagery and copy, the "Buy Ohio" call to action, any third-party plugin code.

## rea status
`rea analyze-javascript-application` was run against the theme's `assets/js` (18 files); the run completed but its detailed output was not reviewed in M1. Findings above come from the source tree and live computed styles. If a deeper trace of the slider is needed, it is an M2 task.
