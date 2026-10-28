# NexxBuild M2 Completion Report

Date: 2026-10-28. Branch: `m2-frontend-foundation` (from `main` at `d0402b7`). Author: Claude Code (Sonnet 5.5) for the owner.

## 1. Milestone status
**Partially completed, ready for project-manager review.** The frontend foundation is built, tested and running on the VPS. Not complete against the master prompt's acceptance list because: (a) a production deployment **did** happen, on the owner's explicit later instruction (the master prompt said not to deploy in M2); (b) Firefox, Safari and real-device checks were not possible; (c) several tools the owner asked to be used were not actually used (see section 12); (d) the domain is not yet connected (needs the owner's DNS change and an email for the TLS certificate).

## 2. Implementation summary
A Next.js 16 / React 19 / TypeScript / Tailwind 4 application in `frontend/`, a representative homepage shell and a `/contact` form foundation, plus `deploy/` (Nginx, systemd, bootstrap, deploy, rollback) and the VPS bootstrapped and serving it. Built: tokens and two themes, 16 reusable components, responsive shell (announcement bar, sticky header, full-screen menu, footer, back to top), motion infrastructure, metadata/robots/sitemap/JSON-LD, typed API client, signed revalidate endpoint, health endpoint, tests.

## 3. Application architecture
See `M2-ARCHITECTURE.md`. Key decisions: `frontend/` + `src/`; Server Components by default; `server-only` env and API modules; standalone output on a self-hosted Node runtime behind Nginx (Option 1 in `ARCHITECTURE.md`); route registry (`config/routes.ts`) driving sitemap so unbuilt routes never leak; no global state library.

## 4. Design system
Direction A tokens ported from the M1 mockup into semantic CSS variables per theme (`data-theme` only; the brand kit's system-preference switching was intentionally not imported because it contradicts the dark-first rule D-24). Bricolage Grotesque (OFL) variable font via `next/font/local`. 7-step type scale, radius family (6/14/16/22/pill), breakpoints 480-1536, container `min(88vw,1320px)`, motion vocabulary. Dark by default, light via toggle, persisted, no flash (init script before paint), works with storage blocked.

## 5. SEO implementation
See `M2-SEO-IMPLEMENTATION.md`. Done: central metadata builder, canonicals, environment-based indexing, robots.txt, sitemap from real routes only, Organization/WebSite/BreadcrumbList with no invented facts, semantic structure, content without JS. Deferred: CMS-supplied metadata (M5), per-page metadata (M4/M7), redirects (M5/M9), HSTS and analytics (M9).

## 6. API readiness
Typed, server-only, anonymous client with timeout, tagged caching, Zod validation and typed errors; schemas for the **proposed** endpoints (they do not exist yet); signed `/api/revalidate` (HMAC, timing-safe, 5-minute window, tag allow-list, closed until a secret is set). Remaining for M5: the Laravel instance and `/api/public/*` endpoints, `API_BASE_URL`, `REVALIDATE_SECRET`, `images.remotePatterns` for the CMS host, a publish hook, and the enquiry route handler (M6).

## 7. Accessibility
Targeting WCAG 2.2 AA. axe-core: 0 violations on `/` and `/contact` in both themes (one decorative watermark excluded and documented). Keyboard: skip link, focus trap and return in the menu, visible focus, every focus stop on top and on screen, scroll-spy. Reduced motion and a pause control for all loops. Issues found and fixed: menu focus not landing in the dialog; 320 px header overflow. **M1 "Project details covered when focused":** reproduced on the mockup, root cause identified (stale `position: fixed` coordinates after focus-driven scroll), not applicable to the M2 shell, fix and acceptance criteria assigned to M3. Not verified: real screen readers, real devices, hand tests at 400% zoom.

## 8. Testing
Typecheck pass; ESLint pass; Prettier pass; Vitest 30/30; Playwright 32/32 on a production build (one earlier run had 6 environment failures from Chrome crashing under load, resolved by re-run and a worker cap); live-URL matrix 0 fail across 13 runnable checks (Firefox/WebKit skipped); page scan 1 accepted failure (technology-logo hues). Details: `M2-TEST-RESULTS.md`.

## 9. Performance
Measured on the live VPS (mobile emulation, unthrottled, median of 5, one location): TTFB 412 ms, FCP/LCP 1.1 s, CLS 0, load 2.0 s, JS about 224 KB gzip, font 254 KB gzip (reduced from 408 KB by enabling gzip for TTF). No Lighthouse score exists (tool not installed). Largest known opportunity: font subsetting to WOFF2.

## 10. Hosting readiness
Done: Ubuntu 26.04 VPS (2 vCPU, 7.7 GiB) inspected, Nginx/Certbot/UFW/Node 22/service user installed, systemd unit and Nginx site installed, first release live over HTTP, deploy and rollback scripts. Remaining before launch: DNS A records (owner), TLS issuance (needs owner email), HSTS after verification, monitoring and alerts, backups (when state exists), disabling SSH password login and rotating the root password (the password was shared in chat). See `M2-VPS-READINESS.md`.

## 11. Files changed
- New: `frontend/` (app, components, config, hooks, lib, e2e, tests, public assets, scripts), `deploy/` (README, config, nginx x2, systemd, 6 scripts), `docs/M2-ARCHITECTURE.md`, `M2-SEO-IMPLEMENTATION.md`, `M2-VPS-READINESS.md`, `M2-TEST-RESULTS.md`, `M3-IMPLEMENTATION-HANDOFF.md`, this report.
- Modified: `docs/MILESTONES.md` (M2 and M9 rows only).
- Not touched: `design/m1/**`, `ai-setup/**`, KMD Agency repository and database, other docs.
- Brand assets copied (not moved) from `design/m1/assets` and the brand kit; Bricolage Grotesque and its `OFL.txt` copied from `design/m1/fonts-open`. No Fontshare or SlimKing files committed; no secrets committed (scan run).

## 12. Outstanding issues
1. **Tools requested but not used.** The owner asked for impeccable, taste-skill, ui-ux-pro-max, the 21st.dev, Magic UI and `rea` MCP servers, `/app-designer`, and design references from the KMD Agency and Afrimall repositories. In practice the build ported the approved M1 mockup (which already encodes those references); `web-designer` (scan, matrix) and `apple-design` (motion principles) were used. The MCP tools, `rea`, impeccable, taste-skill, ui-ux-pro-max and the KMD/Afrimall repositories were **not** consulted; `app-designer` is for iPhone apps and was not applicable. They remain installed and available for M3.
2. Dev-only fixtures: the four projects, their screenshots and the "Project details" copy depend on client permission (D-09, D-22); hidden in production.
3. Technology-logo brand-use terms (D-21); hue-family scan failure accepted.
4. Contact: no email, phone or socials exist (D-11); enquiries are not live (M6), so the primary CTA leads to a disabled form.
5. Font payload and JS budget (see handoff).
6. Firefox, Safari, Windows ClearType, real phone, real screen readers unverified.
7. The first VPS release was built from an uncommitted working tree.
8. Dependencies: npm 10.9.3 needs `legacy-peer-deps`; ESLint 9 reports as end-of-life upstream (ESLint 10 exists; blocked on plugin support, to revisit).

## 13. Risks and dependencies
Indexability: with `APP_ENV=production` the shell becomes indexable when DNS points here; use `APP_ENV=staging` to hold it private. The single VPS will host Next.js, Laravel and MySQL in M5; memory and backups need planning. Domain DNS currently points at `2.57.91.91`; changing it replaces whatever is served there. Approval items from M1 (D-01 to D-07, review publication, direction, deviations) are still the owner's. The globe's weight (three.js) is the main M3 performance risk.

## 14. Git status
Branch `m2-frontend-foundation`, created from `main` (`d0402b7`). All M2 work is in one local commit on that branch (see `git log`). Nothing has been pushed, merged or released. `frontend/.env.local` (local only, gitignored) is not committed.

## 15. M3 handoff
`M3-IMPLEMENTATION-HANDOFF.md`: port list with status per section, the focus-bug acceptance criteria, font and bundle budgets, content and permission gates.

## 16. Final recommendation
Ready for project-manager review of the foundation. Recommended before approving M3: (1) answer the permission questions in `M1-DECISIONS-AND-OPEN-QUESTIONS.md` that gate the work section; (2) connect DNS and issue TLS, then re-run the matrix over HTTPS; (3) check the live site on the owner's phone; (4) rotate the root password and disable SSH password login; (5) decide whether the site stays indexable now or `noindex` until M3. **M3 is not authorised by this report.**

## Acceptance criteria check (section 19 of the master prompt)
| Criterion | Result |
|---|---|
| Dev server starts | Pass (run and screenshotted) |
| Production build succeeds | Pass (locally and on the VPS) |
| TypeScript, lint | Pass |
| Automated tests | Pass (30 unit, 32 e2e) |
| Approved tokens implemented | Pass |
| Dark default, light toggle persists | Pass (e2e) |
| Reusable accessible components | Pass (axe, component tests) |
| Navigation works desktop and mobile | Pass (e2e at 390 and 1440; menu keyboard tests) |
| No horizontal overflow at tested widths | Pass (320, 375, 768, 1024, 1440, both themes) |
| Reduced motion respected | Pass (e2e) |
| SEO metadata utilities work | Pass |
| Sitemap and robots valid | Pass |
| Structured data valid where present | Pass for content and parsing; **not** run through Google's Rich Results or schema.org validators |
| API scaffolding typed and secure | Pass (unit tests, bundle grep) |
| No production credentials exposed | Pass (secret scan, bundle grep) |
| KMD files and data untouched | Pass |
| Existing NexxBuild assets preserved | Pass |
| **No production deployment has occurred** | **Not met by owner instruction**: deployed to the VPS over HTTP on 2026-10-28 |
| Documentation accurate | Reviewed against the code and measurements in this session |
| Deferred M3 work identified | Pass |
