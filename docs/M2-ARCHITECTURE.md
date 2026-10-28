# M2-ARCHITECTURE

What was built in `frontend/`, why, and where the seams for M3 to M9 are.

## Stack (verified versions, installed 2026-10-28)
| Layer | Choice | Version | Note |
|---|---|---|---|
| Framework | Next.js App Router, Turbopack | 16.4.3 | `output: "standalone"`, `trailingSlash: false`, `poweredByHeader: false` |
| UI | React | 19.3.1 | Server Components by default |
| Language | TypeScript, `strict` + `noUncheckedIndexedAccess` | 5.9.3 | TS 7 was available; held back until the Next/ESLint plugins support it |
| Styling | Tailwind CSS 4 (`@theme inline`, CSS tokens) | 4.3.3 | No `tailwind.config`; tokens live in `src/app/globals.css` |
| Motion | `motion` (LazyMotion + `domAnimation`) | 14.7.1 | One consumer in M2 (hero tile stack) plus CSS for everything else |
| Validation | `zod` | 4.6.7 | env, API responses, revalidate body |
| Icons | `lucide-react` | 1.63.0 | Technology logos stay official coloured SVGs in `public/tech` |
| Variants | `class-variance-authority`, `clsx`, `tailwind-merge` | | shadcn/ui pattern, hand-written primitives (no CLI-generated files) |
| Tests | Vitest 4 + Testing Library + jsdom 26; Playwright 1.64 (system Chrome) + axe-core | | |
| Lint/format | ESLint 9.39 (`eslint-config-next`), Prettier 3.9 + Tailwind plugin | | ESLint 10 exists; kept on 9 for plugin compatibility |

**Deliberately not installed:** `three` (globe is M3, loaded lazily), `react-hook-form` (M6), Redux/Zustand (no shared client state exists), Docker/Redis.

**Install note:** npm 10.9.3 crashes ("Cannot read properties of null (reading 'edgesOut')") resolving the peer-dependency set, so `frontend/.npmrc` sets `legacy-peer-deps=true`. `@testing-library/dom` is added explicitly because that flag skips peers.

## Layout
```
frontend/
  src/
    app/            layout, page, contact/, not-found, error, robots, sitemap, manifest, api/{health,revalidate}
    components/
      ui/           button, text-link, heading, section, container, card, badge, form-field, states, arrow-icon
      layout/       announcement-bar, site-header, site-footer, back-to-top, logo
      navigation/   mobile-menu
      motion/       marquee, reveal, pause-control, motion-tokens
      theme/        theme-toggle
      sections/     hero, tech-stack, capability-strip, services-grid, work-preview, final-cta, contact-form-preview
      seo/          json-ld
    config/         site, navigation, routes, fixtures
    hooks/          use-theme, use-reduced-motion, use-scroll-spy
    lib/            env, theme, revalidate, utils/cn, seo/{urls,indexing,metadata,jsonld}, api/{client,schemas,endpoints,errors}
    fonts/          BricolageGrotesque-Variable.ttf + OFL.txt (the only font committed)
    tests/          setup, server-only stub
  e2e/              Playwright specs
  scripts/          assemble-standalone.mjs
  public/           brand/, tech/, work/ (dev fixtures), og/, icons
deploy/             Nginx, systemd, bootstrap/deploy/rollback scripts (see deploy/README.md)
```
The M2 brief proposed `frontend/app/...` without `src/`; `src/` is used because the repository root already holds `docs/`, `design/` and `ai-setup/` and the master prompt proposed `src/`.

## Server/client boundary
Server by default. Client components are limited to what needs the browser: `site-header`, `mobile-menu`, `theme-toggle`, `pause-control`, `back-to-top`, `reveal`, `tech-stack`, `form-field`, `contact-form-preview`. `lib/env.ts`, `lib/api/*` and `lib/seo/metadata.ts` import `server-only`, so importing them from a client component fails the build (this is what keeps `API_BASE_URL` and `REVALIDATE_SECRET` out of the browser; an e2e test also greps the shipped JS).

## Design system
- **Semantic tokens** (`--background, --foreground, --surface, --muted, --muted-foreground, --primary, --primary-foreground, --accent, --accent-foreground, --highlight, --border, --ring`) per theme, exposed as Tailwind colours. No hex in components, except two deliberate cases: technology brand colours (`tech-stack.tsx`, data) and the amber error/warning accent.
- **Theme selection is by `data-theme` on `<html>` only.** The brand kit's `tokens.css` switches on `prefers-color-scheme`; that contradicts owner decision D-24 (dark first for everyone), so it is not imported. Values are the same palette; `light` background is pure white (owner decision), `--highlight` is lime on dark and lime-deep `#6F930B` on light (used only for large or bold text and numerals).
- **Theme flow:** server renders `data-theme="dark"`; an inline script in `<head>` applies a stored `"light"` before first paint and adds the `js` class; `useTheme` reads the attribute via `useSyncExternalStore` (server snapshot `dark`, so no hydration mismatch); writes are wrapped in try/catch.
- **Type scale (7 steps):** display, h1, h2, h3, lead, body, small, plus label and eyebrow. Bricolage Grotesque variable font via `next/font/local` with `adjustFontFallback: "Arial"`. Display tracking is negative, body near zero.
- **Radius family:** chip 6, card 14, button 16, panel 22, pill. **Breakpoints:** 480/768/1024/1280/1536. **Container:** `min(88vw, 1320px)`.
- **Motion vocabulary:** `motion-tokens.ts` (durations, `easeDecel`, springs `settle` (no bounce) and `flick` (0.2 bounce, only after momentum)). CSS marquee with the `nx-ambient` class, a global pause (`html[data-motion=paused]`), reduced-motion overrides, reveal that is visible by default and only "arms" elements that start below the fold.

## Differences from the M1 mockup (all intentional)
| Mockup | M2 | Why |
|---|---|---|
| Left vertical theme pill and right vertical "Follow us GH/LI/X" | Theme toggle in the header; vertical label dropped | No verified social profiles exist (D-03/D-11); one toggle that works at every width |
| Nav: Services, Work, Stack, Process, Reviews, Contact | Services, Work, Contact | Only sections that exist in the shell are linked |
| Announcement copy "...under one roof" | Dropped that phrase | Marked "C" (unconfirmed) in `HOMEPAGE-CONTENT.md` |
| Pause button in the hero note | Pause control inside the announcement bar | Always reachable; satisfies WCAG 2.2.2 for all loops |
| Inline `<img>` SVG logos | `next/image` with `unoptimized` (SVG) | Dimensions known, no layout shift |

## API layer (CMS readiness)
`lib/api/client.ts` `apiGet(path, zodSchema, {revalidate, tags, query, signal})`: server-only, anonymous (`credentials: "omit"`), 8 s default timeout (`API_TIMEOUT_MS`), tagged `fetch` caching with a 600 s fallback, typed `ApiError` kinds (`not-configured | timeout | network | http | invalid-response`) carrying the Laravel `{message, errors}` envelope. `schemas.ts` models the PROPOSED endpoints of `API-CONTRACT.md` as allow-lists; `endpoints.ts` exposes `api.services/service/projects/sitemap`. No page calls them yet and the endpoints do not exist until M5. `POST /api/revalidate` verifies an HMAC-SHA256 signature (timing-safe), a 5-minute timestamp window and an allow-list of tags, and is closed (503) until `REVALIDATE_SECRET` is set.

## Rendering
Home and contact are statically generated. `SHOW_DEV_FIXTURES` and `APP_ENV` are read when the page is rendered, so changing them requires a rebuild (the deploy script rebuilds on every release).
