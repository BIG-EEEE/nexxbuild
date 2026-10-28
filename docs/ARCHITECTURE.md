# ARCHITECTURE — NexxBuild public site and Laravel CMS

Status: **proposal for review**. Based on `ADMIN-AUDIT.md`. Nothing here is built.

## 1. The two decisions the audit forces

### Decision 1: share the KMD database, or run a separate instance?

The audit found a single-brand platform (single-row `site_settings`/`homepage_settings`) whose `projects` table also holds real client work. Pointing NexxBuild at the live KMD database would mix brands and expose a risk of leaking client data through a public API.

**Recommendation: a separate instance of KMD Agency for NexxBuild**, with its own database, installed through the existing installer (it is built as a packaged product). The admin is reused, but nothing is shared with the live KMD site.

| Option | Pros | Cons |
|---|---|---|
| **A. Separate instance (recommended)** | Zero risk to KMD. Brand isolation. Uses the product as designed. NexxBuild can later ship API changes without touching KMD | A second Laravel deployment, licence activation and update process |
| B. Share KMD's DB, add a brand column | One admin | Invasive migrations on a live production system. Violates "do not destabilise KMD" |
| C. New Laravel CMS | Clean | Throws away the existing admin investment |

### Decision 2: Next.js frontend, or reuse the Inertia/React public site?

The blueprint proposes Next.js. The audit shows the platform already renders its public site with React 19, TypeScript and Tailwind 4 via Inertia, and runs on Apache shared hosting. A Next.js server probably cannot run there (unverified).

| Option | Pros | Cons |
|---|---|---|
| **1. Next.js + Laravel JSON API** (blueprint) | Strongest public-site architecture and ecosystem. Static generation. The admin stays headless | Needs a Node-capable host. Needs a new public API. Two deployments. Cache invalidation across them |
| **2. New public theme inside the Laravel app (Inertia)** | One deployment, no API, no CORS, existing SEO/sitemap/forms work as they are. Works on the current host | Cannot use Next.js features. The public design is coupled to the Laravel release |
| **3. Next.js with static export** (`output: 'export'`), rebuilt on publish via webhook | Static files run on any host. Fast. Still the blueprint stack | No server features. Needs a rebuild step, and a new publish webhook and API. Enquiry form posts directly to Laravel (CORS) |

**Recommendation:** keep the blueprint's Next.js stack, but pick the deployment by **hosting**:
- If the frontend host runs Node (Vercel or a Node-capable plan): **Option 1**.
- If only static/PHP hosting is available: **Option 3**.
- **Option 2** is the fallback if we decide the second deployment is not worth it.

The code for options 1 and 3 is the same. They differ only in `next.config` and a rebuild hook, so the frontend can start before the host is chosen. **Open question for you: where will the public site be hosted?**

## 2. Target architecture

```
 Visitor ──> Next.js (App Router, TS, Tailwind 4, shadcn/ui, Motion)
                 │  server-side fetch (build or request time)
                 ▼
          Laravel (separate KMD Agency instance, own MySQL)
            ├─ /api/public/*   NEW, read-only, allow-listed serializers
            ├─ POST /api/public/enquiries  → Form Builder submission pipeline
            └─ Admin portal (existing) = source of truth
```

### Content delivery
- Next.js fetches `/api/public/*` on the server. The browser never calls Laravel for content. This removes CORS from content reads.
- Only the enquiry POST is browser-to-Laravel, unless proxied through a Next.js route handler. **Recommendation: proxy through a Next.js route handler** so there is no CORS and no Laravel origin in the browser, and secrets stay server-side.
- Responses are Zod-validated in the frontend, so a backend change fails loudly.

### Draft and published
- Services, FAQs, testimonials, posts, pages: `status = published`.
- Projects: `is_public = true AND published_at <= now()`.
- Public serializers must be an **allow-list** per model. Never `->toArray()` a `Project`, which carries `budget`, `internal_notes` and `client_id`.

### Caching and invalidation
- Laravel: `FlushesContentCache` is the existing hook (CDN coverage unverified).
- Next.js: tagged `fetch` caching plus on-demand revalidation. Laravel calls a signed `POST /api/revalidate` on publish (Option 1), or a rebuild webhook (Option 3).
- A time-based fallback revalidation (for example 10 minutes) guards against a missed webhook.

### Media
- API returns absolute URLs, with width and height and alt text, so `next/image` has dimensions. The `media` table has `width`, `height` and `alt_text`.
- WebP/AVIF variants already exist in the media library (see the media migration).
- Add the Laravel host to `images.remotePatterns` (Option 1). For Option 3, use `unoptimized` or a loader, since static export has no image optimiser.

### Security boundaries
- `/api/public/*`: GET only, `throttle` named bucket, no auth, published allow-list only.
- Enquiry POST: validated server-side by the existing Form Builder rules, throttled (existing `form-submit` 10/min), reCAPTCHA setting already supported, honeypot added.
- Revalidate endpoint: HMAC-signed, secret in env on both sides.
- No admin cookies or sessions are used by the public site.

### Rate limiting and errors
- The API returns a consistent JSON error envelope. Next.js has `error.tsx`/`not-found.tsx` and shows a degraded static fallback if the API is down (at build time a failing fetch should fail the build, not publish an empty site).

## 3. Minimal Laravel changes (smallest practical set)

All additive, in the NexxBuild instance only:

1. `routes/api.php` + a `Public/Api` controller group, with Resource classes (allow-lists).
2. Endpoints: site-settings, homepage, services (+slug), projects (+slug), faqs, testimonials, posts (+slug), navigation, enquiry POST, sitemap data.
3. Migrations on `services` for `features` and `process_steps` json. Optionally `is_case_study` on `projects`.
4. Optional: a `homepage_blocks` json column for reorderable sections (see `CONTENT-MODEL.md`).
5. A publish hook that calls the Next.js revalidate or rebuild endpoint.
6. Tests for each endpoint, including "draft is never returned".

Not changed: portal routes, auth, client portal, commerce, licensing, update system.

## 4. Rendering strategy (Next.js)

| Page | Strategy |
|---|---|
| Home, About, Process, Services index, Service detail, Projects index, Project detail, Blog index/post, FAQ, legal | Static generation with revalidation |
| Contact / Start a project | Static shell, client form, server action or route handler for submit |
| 404 | Static |

Client components only for navigation drawer, theme toggle, form, carousels and motion.

## 5. Brand kit integration (audit result)

Verified from `C:\Users\USER\Downloads\NexxBuild_Brand_Identity_Kit_v2\...`. Originals are not to be modified; copy into the app.

| Need | Asset |
|---|---|
| Header, desktop | `logos/nexxbuild-horizontal-compact-light.svg` / `-dark.svg` |
| Header, under 480px | `icons/nexxbuild-icon.svg` (dark UI: `nexxbuild-icon-onink.svg`) |
| Footer / dark sections | `logos/nexxbuild-horizontal-dark.svg`, `stacked-dark` |
| Mono jobs | `logos/nexxbuild-monochrome-*.svg` |
| Favicon | `icons/favicon.svg`, `favicon.ico`, PNGs in `icons/png/` (listed in README) |
| Social | `exports/og-image-1200x630.png`, `exports/linkedin-cover-1128x191.png` |
| Manifest | `web/manifest.webmanifest` |

**Tokens** (`tokens/tokens.css`, prefix `--nx-`): primary `#075E54`, accent `#D5F36B`, ink `#111A18`, canvas `#F7F8F2`, surface `#EDF1E8`, muted `#59665F`, derived `lime-deep #6F930B`, `teal-bright #12A08E`, `surface-dark #18231F`, `muted-dark #9FB0A7`, lines `#DCE3D6`/`#2A3732`. Radii 6/10/16/pill. Spacing 4 to 128. Breakpoints 480/768/1024/1280/1536. Semantic light/dark themes exist as `--nx-bg`, `--nx-text`, etc., selected by `prefers-color-scheme` or `data-theme`.

**Tailwind 4 integration (proposed):** import `tokens.css` unchanged, then map in `@theme inline` (for example `--color-primary: var(--nx-primary)`). Components then use semantic names (`bg-bg`, `text-text`, `bg-primary`) so dark mode needs no `dark:` variants. Typography scale comes from `typography.json` and `--nx-text-*` clamp values.

**Fonts:** Clash Grotesk, Pilcrow Rounded (Fontshare FFL: free for commercial use, **files may not be redistributed**) and SlimKing (**no licence file; source unconfirmed**). Consequences:
- Font binaries must not be committed to a **public** repo. Keep nexxbuild private, or gitignore `fonts/files/` and document manual placement.
- SlimKing needs a licence check before launch. Fallback: `Helvetica Neue, Arial`.
- Use `next/font/local` with the six files listed in `TYPEFACE-SOURCES.md`.

**Brand-kit observations:** the light-mode "build" lime `#6F930B` is a derived value, not one of the six approved colours. The kit's README says the logo lettering is outlined, so logos work without fonts. There are no stationery mockups.

## 6. Deployment implications

- Laravel instance: same recipe as `docs/DEPLOYMENT.md` (SSH `unzip`, `storage:link`, cron, optional worker). Use a subdomain such as `cms.<domain>`.
- Frontend: depends on the hosting answer above. Domain, HTTPS, env vars (`API_BASE_URL`, `REVALIDATE_SECRET`) are needed for either.
- Backups: DB and `storage/app/public` for the Laravel instance. Frontend is rebuildable from git.

## 7. Trade-offs

- Option 1 or 3 means two deployments and a contract to maintain, in exchange for a stronger frontend. Option 2 trades that for simplicity.
- A separate Laravel instance means a second licence activation and update stream to maintain. That cost is accepted for isolation.
- A controlled block model (not a free page builder) keeps the design system intact but limits editors.

## Update after M1: hosting
The owner confirmed Hostinger VPS (plan size unconfirmed, see D-01). That selects **Option 1**: a persistent Next.js server plus the Laravel JSON API on the same or a separate VPS, behind Nginx. Static export and the Inertia theme are no longer needed. Remaining checks: Node version and process supervision, memory headroom, backups.
