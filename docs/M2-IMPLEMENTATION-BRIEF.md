# M2-IMPLEMENTATION-BRIEF (frontend foundation)

Do not start until the owner approves the design direction and architecture decisions D-01 to D-07, D-16.

## Architecture assumptions
Next.js (App Router) and TypeScript on a Hostinger VPS behind Nginx, run by a process manager (systemd or PM2). Laravel (separate KMD Agency instance, own MySQL) as CMS and content API. No Docker, Redis, queues or WebSockets unless a requirement appears. Separate staging and production.

## Dependencies
`next`, `react`, `typescript`, `tailwindcss` (v4), `motion`, `three` (globe only, loaded lazily), `zod`, `react-hook-form`, `lucide-react` or a single icon family, shadcn/ui primitives as needed, `vitest`, `@playwright/test`, `eslint`. No others without justification.

## Structure
```
frontend/
  app/            routes, layouts, metadata, sitemap.ts, robots.ts
  components/ui/  button, card, input, pill, accordion
  components/site header, announcement-bar, footer, theme-toggle
  components/home hero-stack, tech-globe, product-strip, testimonial-wall, ...
  lib/            api client, zod schemas, seo helpers
  styles/         tokens.css (from the brand kit), globals
  public/         logos, icons, tech logos
  tests/
```

## Design tokens
Import `tokens.css` unchanged; map semantic names in Tailwind's `@theme`. **Dark first on every page**: the server renders `data-theme="dark"` and ignores `prefers-color-scheme`; light is opt-in through the toggle and persisted in `localStorage` with try/catch. Set the theme in an inline script before paint so there is no flash.

## Port list (from the M1 mockup)
Announcement marquee, header with pill nav and mobile sheet, hero icon stack, product strip, tech globe (Qavero hero-globe, client component, lazy `three`), capability strip, work grid, services grid, process, testimonial wall (Magic UI pattern), final CTA, footer. Reduced-motion variants for every loop.

## Rendering and API
Static generation with revalidation for public pages; fetch from `/api/public/*` on the server; Zod-validate responses; `error.tsx`, `not-found.tsx`, skeletons. Enquiry POST through a route handler.

## SEO foundations
`generateMetadata` per route, canonical helper, `sitemap.ts`, `robots.ts`, JSON-LD helpers, image sizing, trailing-slash policy, `noindex` on staging.

## Accessibility and testing
Landmarks, skip link, focus styles, keyboard menu, contrast checks, alt text. Vitest for utilities, Playwright for navigation, theme toggle and enquiry form, plus an axe pass.

## Environment
`API_BASE_URL`, `REVALIDATE_SECRET`, `SITE_URL`; secrets never in the client bundle.

## Fonts
`next/font/local` with the licensed files kept outside git; fallback stacks documented in `DESIGN-SYSTEM.md`.

## Acceptance
Type check, lint and tests pass; layouts verified at 390, 768, 1024, 1440; no layout shift from images; both themes work; reduced motion honoured; staging deploy reachable and `noindex`.

## Exclusions
Content API implementation (M5), enquiry backend (M6), final copy and all inner pages (M4, M7), analytics tags, production launch.
