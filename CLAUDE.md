# NexxBuild: instructions for any AI working in this repo

NexxBuild is a software, web and automation agency ("Built for What's Next."). This repo holds the M0 audit, the M1 strategy and design package, and the homepage mockup. **M2 (the Next.js build) has not started** and must not start until the owner approves the items in `docs/M1-REPORT.md`.

## Read first, in this order
1. `docs/M1-REPORT.md` (state of the project and what needs approval)
2. `docs/M1-DECISIONS-AND-OPEN-QUESTIONS.md`
3. `docs/AI-SETUP.md` (**how to set up your environment, skills, MCP servers and links**)
4. `docs/DESIGN-SYSTEM.md`, `docs/HOMEPAGE-DESIGN.md`, `docs/OHIO-REFERENCE.md`
5. `docs/M2-IMPLEMENTATION-BRIEF.md`

## Project rules (from the owner)
- **Dark mode first** on every page. Light is opt-in through the toggle. Light page background is pure white.
- Typography is **Bricolage Grotesque** (open licence, `design/m1/fonts-open/`). Never commit the Fontshare fonts or SlimKing.
- Use **official coloured technology logos**. No outlines on decorative rings. Inline diagonal arrows on every link item, shown on hover, focus and tap.
- **Real content only:** projects are Afrimall, Photonnic, Cadence Storefront, Qavero. Never Bizma or Cadence admin. Reviews are the two real KMD Google reviews. Never invent clients, quotes, metrics or photos of real people.
- Animations: smooth deceleration, no bounce (except the site opener's letters), honour `prefers-reduced-motion`, and give a pause control for auto-moving content.
- Check every change at 390px and 1440px, in both themes, and on a real phone when possible.

## Do not
- Modify the KMD Agency repo or connect to its production database. NexxBuild gets its own Laravel instance and database.
- Commit secrets, API keys, tokens or font binaries.
- Install software, add MCP servers or run downloaded scripts without telling the human first (see `docs/AI-SETUP.md`).
- Publish client screenshots or review quotes beyond this private repo until the owner records permission (decisions D-09, D-22).

## Run and verify
`python -m http.server 8765` from `design/m1`, then open `http://127.0.0.1:8765/direction-a/index.html`. Full commands are in `docs/AI-SETUP.md`.
