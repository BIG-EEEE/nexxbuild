# NexxBuild repo status report (2026-10-29)

Repo `Prince20200/Nexxbuild`. Production branch: `m4-services-portfolio` (latest deployed commit `5d4249d`, release `20261029T150357Z`). `main` is at `7c6f4a1` and does not contain M4 or the contact work.

## 1. What the project is
NexxBuild is a software, web and automation agency ("Built for What's Next."). The repo holds the audit (M0), strategy and design (M1), the Next.js site (M2 to M4), and the deploy tooling for the owner's VPS. The Laravel CMS (M5) and the enquiry backend (M6) are not built.

## 2. Milestone status
| M | Focus | Status |
|---|---|---|
| M0 | Audit of the KMD platform | Done (`ADMIN-AUDIT.md`, `ARCHITECTURE.md`, `CONTENT-MODEL.md`, `API-CONTRACT.md`) |
| M1 | Strategy, design, SEO plans, homepage mockup | Done. One direction rendered, approved as final by the owner |
| M2 | Next.js foundation, design system, SEO helpers, API scaffolding, deploy scripts | Done and merged to `main` |
| M3 | Homepage | The approved M1 mockup is served verbatim at `/` (static HTML in `frontend/public/m1/`), merged to `main` |
| M4 | Services and portfolio pages | Built, deployed, **not merged** |
| M5 | Laravel instance and content API | Not started. Handoff written (`M5-CMS-HANDOFF.md`) |
| M6 | Enquiry sending | Not started. The form is a visible preview with sending off |
| M7 | Supporting pages and SEO | Not started |
| M8 | QA, performance, security | Not started |
| M9 | Launch | Pre-work done early: VPS, deploy and rollback scripts, domain and TLS are live. Monitoring, backups and the launch checklist remain |
| M10 | Ongoing SEO | Ongoing |

## 3. What the live site contains (https://nexxbuild.org)
- **Home `/`**: the approved mockup. Its buttons now lead to `/services/<slug>`, `/work/<slug>`, `/work` and `/contact`. The footer email links to enquiries@nexxbuild.org.
- **`/services`** and six service pages (website design and development, e-commerce, custom software and web applications, mobile apps, AI and business automation, API and systems integration). Each has a 3D icon, deliverables, process, technologies, FAQs, related projects and a call to action.
- **`/work`** and four project pages: Afrimall, Photonnic, Cadence Storefront, Qavero. Copy is restrained, with no invented outcomes, quotes or clients.
- **`/contact`**: teal hero with floating 3D icons and the vertical "Get in Touch" word; intro beside an enquiry form; cards for email (enquiries@ and sales@nexxbuild.org), phone (+233 59 193 2184, +233 53 562 5178) and working hours (a pulsing "Active" dot, no hours supplied); a "see our work" panel. The form has name, work email, company, service, timeline, budget, description, link and an optional file drop (5 files, 10 MB each, listed types). **Sending is off**: the form says so and points to the email and phones. The page is `noindex` and not in the sitemap until M6.
- **Shared shell** on every inner page: the homepage's announcement bar, header, footer, and the left vertical dark/light rail. Dark is the default, light is opt-in, and the choice is shared with the homepage (`nx-theme`).
- **Plumbing:** `/api/health`, signed `POST /api/revalidate` (closed until a secret is set), `robots`, `sitemap` (only visible pages), `manifest`, JSON-LD (Organization with email and phone, Service, CreativeWork for projects, BreadcrumbList), 404 and error pages.

## 4. Code layout (`frontend/`)
- Stack: Next.js 16.4.3 App Router (standalone output), React 19, TypeScript strict, Tailwind 4, Zod 4, Vitest 4, Playwright with axe, ESLint, Prettier. About 93 source files.
- `src/lib/content/` is the typed content layer: Zod schemas, publication visibility (`published`, `review`, `draft`; review shows only outside production with `CONTENT_PREVIEW=true`), and a repository with relationship helpers. Fixtures live in `src/content/` and are swapped for the API in M5 without touching pages.
- `src/components/`: `ui` (button, form fields, file drop, heading, states), `content` (page hero, cards, FAQ, process, breadcrumbs, 3D icon), `contact`, `layout` (header, footer, announcement bar), `theme` (rail, toggle), `motion` (pause control, marquee, reveal), `sections`, `seo`.
- `src/lib/seo/` (metadata and JSON-LD helpers), `src/lib/api/` (anonymous server-only client, endpoint tags, schemas), `src/config/` (site details, navigation, routes).
- Assets: `public/m1/` (the homepage and its images), `public/work/` (project screenshots), `public/3d/icons/` (13 transparent 3D icons from 3dicons.co, CC0, licence file included), `public/tech/color/` (official technology logos), Bricolage Grotesque (OFL) font. No Fontshare or SlimKing binaries are committed.
- `deploy/`: `deploy.sh` (archives the committed `frontend/`, builds on the server, smoke-tests on a private port, swaps atomically, health-checks and verifies through Nginx), `rollback.sh`, bootstrap, TLS scripts, Nginx and systemd units. Releases are kept on the server for rollback. Secrets and the SSH key are not in the repo.
- Docs (`docs/`, 33 files): M0 and M1 strategy and SEO documents, M2 to M4 implementation reports and test results, `M5-CMS-HANDOFF.md`, `MILESTONES.md`, `SITEMAP.md`, and the decision log `M1-DECISIONS-AND-OPEN-QUESTIONS.md`. `ai-setup/` and `CLAUDE.md` hold the project rules for AI helpers.

## 5. Quality evidence
Last full run (before today's contact tweaks): type check, lint and Prettier clean; 77 unit tests; 74 browser tests in production mode (53 preview-only tests skipped there) and 53 in preview mode, all passing; the design-rule detector found no issues. Today's tweaks were re-checked with the type check, the 77 unit tests and the 10 contact-page browser tests, which pass. The full lint and test run I started afterwards is still finishing. Not covered: a real phone, Firefox and Safari, real screen readers, and real-network performance.

## 6. Today's history (newest first)
`5d4249d` hero icons, "Get in Touch", slim file drop, privacy panel; `9c25d24` 3D icons, contact cards, file attachment; `d883ac2` contact redesign; `44dc75a` homepage header, footer and theme rail on every page; `2780b3f` solid header; `ba40f33` contact buttons; then the M4 build and its docs.

**Uncommitted right now (not live):** the icons are arranged in a ring level with the heading (from 1280px up; below that only the chat bubble shows), and the timeline placeholder is shortened to "When to start?". The new `KMD-ADMIN-AND-SETTINGS.md` and this report are also uncommitted.

## 7. Decisions still open (from the decision log)
- **D-09, D-10, D-22:** written client and reviewer permission to show the projects, screenshots and reviews, and how KMD-built work is credited. The four projects are published on the owner's chat instruction only; this is not recorded as permission.
- **D-11 (part):** email and phones are supplied. Postal address, working hours and social profiles are not.
- **D-01 to D-07, D-12 to D-14, D-17 to D-20:** VPS sizing and other workloads, canonical domain choice, admin host, target markets, analytics, Search Console, blog timing, outreach owner and so on.
- **D-21:** brand-use terms for the technology logos.
- The Cadence screenshots show another company's branding and a customer's first name and initial.

## 8. Risks and housekeeping
1. **Production runs a branch that is not merged.** A deploy from `main` would remove M4. Merging `m4-services-portfolio` is a fast-forward and is the owner's call.
2. **Rotate the root password and the 21st.dev key** pasted into an earlier chat.
3. Homepage dead links remain: About, Insights, Privacy, Terms (`href="#"`), and a "Follow us GH / LI / X" label with no profiles.
4. Privacy bullets on `/contact` promise a person-only reply, no third-party sharing and no mailing list. These must stay true when M6 is built.
5. Stray scratch folders can be deleted: `C:\c\Users\...` and the `main-baseline` folder.
6. The 21st.dev, Magic UI and rea tools were not available in these sessions, so they were not used.

## 9. Next steps
Commit and deploy the pending contact tweaks if wanted; open a pull request to put M4 on `main`; supply working hours; record project permissions; then M5 (separate Laravel instance and public API, see `KMD-ADMIN-AND-SETTINGS.md`) and M6 (real enquiry sending).
