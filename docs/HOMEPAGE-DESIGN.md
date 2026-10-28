# HOMEPAGE-DESIGN

Artifacts: `design/m1/direction-a/index.html` (live mockup), `design/m1/shots/a/` (desktop 1440 and phone 390 renders, sliced), `design/m1/ASSET-INVENTORY.md`. Re-render: serve `design/m1` over HTTP and open `/direction-a/index.html`.

## Deviation from the M1 brief (needs your acknowledgement)
The brief required three genuinely different directions. During M1 the owner decided the site should **follow the Ohio demo's header and structure** (`OHIO-REFERENCE.md`). That decision collapses the exploration to one rendered direction. **Direction B and C below are written as specifications only; they were not rendered.** If you want rendered comparisons, that is a bounded follow-up.

## Direction A: Ohio shell in the NexxBuild brand (rendered, recommended)
Narrative order: what we do (hero), proof (real products moving past), capabilities (strip), tools (orbit), work, services, method, voice of clients, conversion.

| Region | Decision |
|---|---|
| Announcement bar | Lime marquee, 44px, truthful positioning copy |
| Header | Sticky, 12px from top. Round menu button, logo, centre pill nav, secondary and primary buttons. Under 1024px the pill nav hides; under 768px the logo becomes the icon and the secondary button hides |
| Hero | Centred. Pill (descriptor), 2-line display headline, one sentence, two buttons. First screen on desktop shows headline, CTAs and the top of the product strip |
| Product strip | Real screenshots of Afrimall, Cadence Storefront, Photonnic (phone) and Qavero, auto-scrolling, paused on hover, static and scrollable under reduced motion |
| Capability strip | Five outlined icons, hairline separators, stacks to 2 then 1 column |
| Stack orbit | The rotating technology icons, see below |
| Selected work | 12-column grid with deliberate asymmetry (7/5 then 5/7). The phone product sits beside text rather than in a 16:10 crop |
| Services | Six cells in a bordered 3x2 grid (1 column on phones). Numbers in lime, nothing else coloured |
| Process | Four steps with a lime top rule |
| Testimonials | Horizontal marquee of quote cards (Magic UI marquee pattern, MIT). Only two real quotes exist, so the loop repeats them; this is a mockup device, not publishable content |
| Final CTA | One bordered panel, one lime button |
| Footer | 4 columns, logo plus tagline |

### Rotating technology orbit (ported feature)
Three dashed rings (inner 4, middle 5, outer 6 icons) rotating in alternating directions at 34s, 50s and 70s, with each icon counter-rotated to stay upright and the NexxBuild mark at the centre. Icons: React, Next.js, TypeScript, Tailwind CSS, Node.js, Laravel, PHP, MySQL, HTML5, JavaScript, CSS, Framer, Claude, WordPress, Figma. It follows the Orbiting Circles pattern from Magic UI (MIT). Implementation in the mockup is plain CSS with container-query units; in M2 it becomes a client component. Icons come from Simple Icons; verify each logo's brand-use terms before launch (see decisions D-21). Under `prefers-reduced-motion` the rings do not rotate.

### Checks run on the rendered page
Scan at 390 and 1440 reported no failures. Warnings answered: 14 text sizes (will be reduced to a 7-step scale in M2); glass surfaces limited to the header pill and captions (acceptable, may flatten); `seamless` appears only inside a real client quote; the pill above the headline is a deliberate Ohio pattern. Not verified: Windows/Safari behaviour, real-device feel, screen readers.

## Direction B: Product engineering studio (specification only)
Dark sections dominate. Hero pairs the headline with a labelled system diagram (client, API, admin, automation) instead of screenshots. Services read as problem, system, outcome rows. Higher implementation cost (custom diagrams). Best for technical buyers; weaker for small-business owners.

## Direction C: Contemporary partner (specification only)
Asymmetric editorial layout, oversized project imagery, varied section rhythm, lime used for one large block. Highest art-direction cost and risk of inconsistency across CMS-driven pages.

## Recommendation
Build A, borrow B's labelled-diagram idea for one service page, and borrow C's large project imagery on case-study pages. **Owner approval required** before M2.

## Responsive behaviour
Desktop 1440: full header, product strip, 3-column services. Tablet 768 to 1024: pill nav hidden behind the menu button, 2-column strip. Phone 390: icon logo, one primary button, single-column everything, product cards at 78vw, phone card at 44vw. Phone layouts were rendered (`shots/a/390-full-*.png`), not merely compressed.

## Motion principles
Motion explains or signals: marquee and strip show breadth, the orbit shows range of tools, hover on cards confirms interactivity. All loops pause on hover where practical and stop under reduced motion. No custom cursor, no scroll hijack.
