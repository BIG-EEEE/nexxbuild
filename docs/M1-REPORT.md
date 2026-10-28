# M1 REPORT

**Status: delivered for owner review.** M2 does not start until the items in "Approval needed" are answered.

## What M1 produced
- **Homepage concept (rendered):** `design/m1/direction-a/index.html`, served over HTTP from `design/m1`. Desktop and phone renders: `design/m1/shots/a/`. Phone header states: `design/m1/shots/mobile-header/`.
- **Documents (`docs/`):** PROJECT-SCOPE, ADMIN-AUDIT, ARCHITECTURE, CONTENT-MODEL, API-CONTRACT, MILESTONES (M0, updated for M1); OHIO-REFERENCE, DESIGN-SYSTEM, HOMEPAGE-CONTENT, HOMEPAGE-DESIGN, CONTENT-STRATEGY, SITEMAP, KEYWORD-RESEARCH-AND-MAPPING, SEO-STRATEGY, LINK-BUILDING-AND-DIGITAL-PR, SEO-OPERATING-PLAN, CMS-SEO-REQUIREMENTS, ANALYTICS-AND-CONVERSION-PLAN, M1-DECISIONS-AND-OPEN-QUESTIONS, M2-IMPLEMENTATION-BRIEF, COMPONENT-SHORTLIST, M1-REPORT.
- **Assets:** project screenshots (Afrimall, Cadence Storefront, Qavero, Photonnic), web-sized copies in `design/m1/assets/opt/`, brand logos, official technology logos, a composed three-screen Photonnic image, Magic UI (MIT) reference sources.

## Design as built
Ohio-style shell in the NexxBuild brand: lime announcement marquee, sticky header with round menu button, pill nav (scroll-spy) and full-screen menu; hero with a cycling tech-tile stack; product strip; capability strip; Qavero-style tech globe; bento services; stepper process; Magic UI-style review cards; closing CTA; footer; back-to-top. Light and dark themes (light background pure white by owner decision). Typography replaced by Bricolage Grotesque (SIL OFL) by owner decision.

## Verified
- Page scan (390 and 1440): no failures except the hue-family warning, which comes from the technology logos' own brand colours.
- Cross-platform matrix (Windows scaling, Linux, Android, Firefox, Safari, 320px reflow, High Contrast, reduced motion, translation stress): the only remaining failure is the announcement bar's marquee text being clipped by its container, which is how a marquee works.
- Phone emulation at 360, 390 and 430: no horizontal overflow, header and menu working, globe centred, images stay loaded after scrolling past the strip.

## Not verified
- On a real phone (the owner tested and reported issues, all fixed and re-tested only in emulation).
- Real screen readers, real ClearType and font rendering on Windows, and real network performance.
- Search data: the keyword document contains no volumes or difficulty.
- Licence or brand-use terms for each technology logo and for client material (see decisions D-09, D-21, D-22).

## Deviations from the M1 brief
1. Only one visual direction was rendered (owner chose the Ohio-style shell). Directions B and C are specifications only.
2. Brand typefaces replaced with Bricolage Grotesque; brand canvas colour replaced with pure white in light mode.
3. Some brief items were handled by the owner's direction during the work (components and sources chosen by the owner).

## Approval needed before M2
1. Approve Direction A as the build target.
2. Confirm the Afrimall review may be published under NexxBuild, and whether KMD-built work is presented as NexxBuild's.
3. Answer D-01 to D-07 (VPS plan, other workloads, domain, admin host, markets, services).
4. Confirm the typography and light-background deviations are final.

## Safety
No KMD Agency file was modified, and no database, DNS or hosting configuration was changed. KMD content was read only from the local repository and its local development database snapshot; the live KMD site was unreachable from this network. The only live pages read were public ones, with read-only page loads: the Ohio demo, Magic UI, the Mobbin Framer template, easyui.site, and a screenshot of the Qavero landing page hero.
