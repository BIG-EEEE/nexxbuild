# MILESTONES

Sequence follows the blueprint. This file adds dependencies, a status and a risk register.

| M | Focus | Depends on | Status |
|---|---|---|---|
| M0 | Existing system audit | none | **Done, awaiting review** (`ADMIN-AUDIT.md`, `ARCHITECTURE.md`, `CONTENT-MODEL.md`, `API-CONTRACT.md`, `PROJECT-SCOPE.md`) |
| M1 | Strategy, content architecture, design exploration, SEO planning | M0 review | **Delivered for review** (documents in `docs/`, mockup in `design/m1/`). One rendered direction only, by owner decision. See `M1-DECISIONS-AND-OPEN-QUESTIONS.md` |
| M2 | Frontend foundation | M1 approved design | **Delivered for project-manager review** on branch `m2-frontend-foundation` (`frontend/`, `deploy/`, `docs/M2-*.md`). Verified: typecheck, lint, 30 unit tests, 32 e2e tests, axe, live matrix. Open: M3 approval, owner devices, Firefox/Safari, domain DNS and TLS. See `M2-IMPLEMENTATION-REPORT.md` |
| M3 | Homepage | M2 | Not started |
| M4 | Services, portfolio, case studies | M3 | **Built for owner review** on branch `m4-services-portfolio` (not merged, not deployed): `/services`, six service pages, `/work`, four project pages, typed content layer, tests. Projects stay hidden in production until client permission is recorded. See `M4-IMPLEMENTATION-REPORT.md`, `M4-TEST-RESULTS.md`, `M5-CMS-HANDOFF.md` |
| M5 | Laravel instance + content API | M0 decisions. Can overlap M2 to M4 | **Built and verified locally on branch `feature/m5-laravel-cms`; not deployed, not merged.** `backend/` (Laravel 13, adapted from KMD), read-only `/api/v1`, admin screens for the NexxBuild fields, publish gate, redirects, signed revalidation, content import, frontend `CONTENT_SOURCE=api` adapter (default stays `fixtures`). Not done: homepage control (static mockup, see `M5-HOMEPAGE-CMS-PLAN.md`), server install (see `M5-DEPLOYMENT-PLAN.md`). See `M5-IMPLEMENTATION-REPORT.md`, `M5-TEST-RESULTS.md` |
| M6 | Enquiries and conversion | M5 | Not started |
| M7 | Supporting pages and SEO | M4, M5 | Not started |
| M8 | QA, performance, security | all | Not started |
| M9 | Hostinger VPS deployment and launch | M8, D-01 to D-05 | Not started. **Pre-work done early by owner instruction (2026-10-28):** VPS bootstrapped, M2 shell deployed over HTTP at 168.231.112.55, deploy and rollback scripts in `deploy/`. Domain DNS, TLS, HSTS, monitoring, backups and the launch checklist remain M9 |
| M10 | Ongoing SEO, content growth, link acquisition, reporting, conversion optimisation | M9 | Ongoing, never "complete". See `SEO-OPERATING-PLAN.md` |

Acceptance criteria per milestone are as in the blueprint, with these audit-driven additions:

- **M5:** a separate KMD Agency instance is installed for NexxBuild. Every public endpoint has a test that a draft and a private field never appear. The KMD production site is verified unchanged.
- **M6:** the enquiry form is a Form Builder form, not a new table.
- **M9:** the revalidate or rebuild hook is verified end to end (publish in admin, see it on the site).

## Risk register

| # | Risk | Likelihood | Impact | Mitigation |
|---|---|---|---|---|
| R1 | Frontend host cannot run Node | Medium | High | Decide hosting before M2. Use static export (Option 3) or Inertia theme (Option 2) |
| R2 | Public API leaks private project/enquiry data | Low if allow-listed | High | Resource classes as allow-lists, tests per endpoint |
| R3 | Brand and data mixing with the live KMD site | High if DB shared | High | Separate instance (decision 1) |
| R4 | Font licensing (SlimKing unknown, Fontshare no-redistribute) | Medium | Medium | Confirm licence. Keep font files out of public git. Fallback stack |
| R5 | No real portfolio or testimonials at launch | Medium | Medium | Hide empty sections. Launch with fewer, real projects |
| R6 | Fixed homepage sections limit editors | Medium | Low | `homepage_blocks` json with approved block types |
| R7 | Cache invalidation gaps (stale site after publish) | Medium | Medium | Signed revalidate hook plus time-based fallback |
| R8 | Second Laravel instance adds ops burden (licence, updates, backups) | High | Low | Document runbook in M9. Reuse `scripts/build-release.ps1` |
| R9 | Uncommitted work in `KMD-Agency` working tree | n/a | Medium | Not touched. Branch from the real HEAD when the NexxBuild instance is built |
| R10 | Tests not run in audit | n/a | Low | Run the suite on the NexxBuild instance in M5 |
