# ADMIN-AUDIT — existing KMD Agency platform

Audited read-only on 2026-10-28 from `C:\Users\USER\KMD-Agency` (HEAD `a3623fd`). No application code was modified. The working tree there has uncommitted edits to public marketing components (Hero, Navigation, Footer, Landing, Services, Work, StackLogos) and `HandleInertiaRequests.php`. Those were left untouched.

Method: composer.json, package.json, routes, migrations, models, controllers, seeders and docs were read. Anything not read is marked **unverified**.

## 1. Stack (verified)

| Item | Finding | Evidence |
|---|---|---|
| Laravel | 13.8 | `composer.json`: `laravel/framework ^13.8` |
| PHP | ^8.3 (dev machine 8.3.36) | `composer.json`, `php -v` |
| Rendering | Inertia v3 + React 19 + TypeScript, Vite 8, Tailwind 4 | `package.json` |
| Permissions | `spatie/laravel-permission` ^8.3 | `composer.json`, `RolePermissionSeeder.php` |
| DB | MySQL (or SQLite) via installer; 98 migrations | `docs/DEPLOYMENT.md` §1, `database/migrations` |
| Admin UI | Custom, same stack, `Pages/Portal/*`. No Nova or Filament | `M0-ARCHITECTURE.md` §C |
| Tests | 14 feature + 7 unit files, PHPUnit, Larastan (`phpstan.neon`) | `tests/` |
| Hosting seen in docs | Apache shared hosting (Hostinger), SSH/`unzip`, cron, optional queue worker | `docs/DEPLOYMENT.md` §2, §6, §11 |
| Product shape | A packaged, installable product (`/install`, licence activation, update system) | `routes/install.php`, `LicenseState`, `UpdateHistory` |

## 2. Critical findings

1. **There is no REST/JSON content API.** `bootstrap/app.php` only configures JSON rendering for `api/*`. No `routes/api.php` exists. Public pages are Inertia responses from `routes/public.php` (`/`, `/about`, `/services`, `/services/{slug}`, `/work`, `/work/{slug}`, `/pricing`, `/blog*`, `/contact`, `/start-a-project`). The only JSON endpoint is `GET /search`.
2. **The platform is single-brand.** `site_settings` and `homepage_settings` are single-row tables holding "Kwesi Moore Digital" defaults (`brand_name`, `short_name`, logos, `accent_color`, SEO defaults). `projects` also serves the client portal. A NexxBuild site sharing that database would mix NexxBuild content with real KMD client data.
3. **The Laravel app is the production host's constraint.** It is documented for Apache shared hosting. Whether that plan can run a Node server is **unverified**. The brief says not to assume it.
4. **The existing public site already renders in React/Inertia.** A separate Next.js frontend is therefore an architectural choice, not a necessity. See `ARCHITECTURE.md`.

## 3. Capability matrix (the 12 requested areas)

Legend: **S** supported, **P** partial, **C** needs configuration, **I** needs implementation.

| # | Capability | Status | What exists (evidence) | Gap |
|---|---|---|---|---|
| 1 | Global site settings | **S** | `site_settings`: brand, logos (light/dark), favicon, accent, theme default, footer text, contact email/phone/WhatsApp/location/availability, default SEO, GA4. `social_links` table | Needs the NexxBuild values. `accent_color` is one colour, while the brand has six tokens plus dark variants |
| 2 | Homepage content | **P** | `homepage_settings` (single row): hero (eyebrow, 2 headline lines, copy, 2 CTAs), work section with picked `work_project_ids`, trust, testimonials with `testimonial_ids`, FAQ with `faq_ids`, CTA, per-section `*_visible` toggles. `trust_items`. `marquee_images` | Fixed sections and fixed order. No reorderable blocks. Hero has no image slot beyond `hero_image`. Sections `capabilities`, `process`, `whykmd`, `techwall`, `products` are toggles only, with copy hardcoded in React |
| 3 | Services | **S** | `services`: slug, name, tagline, short_description, description, problem, outcomes (json), icon, featured_image, status (draft/published/archived), is_featured, order. SEO via `seo_meta` | No `process_steps`, `features`, or `whats_included` fields. `outcomes` json is the only list. Needs a few json columns |
| 4 | Projects | **S** | `projects`: slug, name, summary, overview, challenge, strategy, results, featured_image, is_featured, is_public + published_at, order. Categories, technologies, services pivots. `project_media` (screenshot/logo/video, alt, caption). `external_url`, role | Gating is `is_public` + `published_at`, not a draft/published enum. Internal fields (`budget`, `internal_notes`, `client_id`) share the table, so a public serializer must be an allow-list |
| 5 | Case studies | **S** | The same row is both. `challenge`, `strategy`, `results` plus `project_sections` blocks (`gallery`, `image_text`, `full_bleed_image`, `metrics`, `testimonial`, `timeline`, `cta`, `custom`; json content, ordered) | No separate "case study" type is needed. A flag such as `is_case_study` could be added if the two should be listed differently |
| 6 | Testimonials | **S** | `testimonials`: author, role, company, avatar, quote, rating, is_featured, status, polymorphic subject, logo and source | Subject can link to a project. Verify the `source` field supports "client-provided" provenance |
| 7 | FAQs | **S** | `faqs`: question, answer, polymorphic `faqable` (global or per-service), status, order | None |
| 8 | Insights / blog | **S** | `posts` (+ categories, tags, authors with slug/bio), featured image + alt, excerpt, reading_time, status, published_at, RSS feed (`/blog/feed`) | None for v1 |
| 9 | Navigation and footer | **P** | `navigation_items`: label, href, `group` (default `primary`), is_external, new-tab, order, is_active. Footer text/copyright in `site_settings` | One flat level. No mega-menu or nested items. Footer link groups are possible via `group` values but need confirming in the React footer |
| 10 | SEO metadata | **S** | `seo_meta` morph (title, description, canonical, og_image, robots) via the `HasSeo` trait. Defaults in `site_settings`. `SitemapController`, `RobotsController`, `LlmsController` | Verify the output for a separate frontend (sitemap must emit the Next.js origin) |
| 11 | Media | **S** | `media` library (disk, path, size, w/h, alt, title, caption, thumbnails, WebP/AVIF variants via `add_optimization_variants_to_media_table`, `config/media.php` 50 MB cap). `StorageFallbackController` for hosts without symlinks | Public API must return absolute URLs. Hotlinking from another origin needs CORS and cache headers checked |
| 12 | Enquiries | **S** | Two paths: `contact_submissions` (name, email, company, service, message, status) via `POST /contact`, throttle 5/min. **Form Builder** (`forms`, `form_steps`, `form_fields` with validation and `conditional_logic`, `form_submissions`) via `POST /forms/{slug}/submit`, throttle 10/min, optional reCAPTCHA, admin and confirmation emails. `StartProjectFormSeeder` already seeds a multi-step project intake | The Form Builder already covers the proposed enquiry fields (project type, budget, timeline, URL). Reuse it rather than extending `contact_submissions` |

## 4. Other reusable assets

- **Roles and permissions:** Super Admin, Admin, Project Manager, Developer, Client. The `manage-website` permission gates content editing for Admin and Super Admin.
- **Caching:** the `FlushesContentCache` concern flushes cache on content model changes, so there is an invalidation hook to build on.
- **Email:** `email_settings`, `email_templates`, `email_logs`, plus SMS settings. Enquiry notifications exist.
- **Security posture:** CSRF on web routes, named throttle buckets, reCAPTCHA settings, 2FA challenge, `EnsureApplicationIsInstalled` middleware.
- **Packaging:** `scripts/build-release.ps1` builds a release zip, and an installer sets up a fresh instance.

## 5. Not verified

- Whether `FlushesContentCache` also clears a CDN, or only the Laravel cache.
- What Inertia SSR or server-rendered text does for SEO. The commit "server-rendered page text" suggests a mechanism, but I did not trace it.
- Exact seeded permission names beyond `manage-website`, `manage-products`, `manage-orders`, `view-analytics`, `manage-communications`.
- Whether the Hostinger plan can run Node.
- Test pass/fail status. Tests were not run, to avoid touching the local database.
