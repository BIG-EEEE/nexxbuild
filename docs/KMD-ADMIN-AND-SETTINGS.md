# KMD Agency admin and settings: what it is and what it does

**Source and limits.** This document restates the read-only M0 audit (`ADMIN-AUDIT.md`, `CONTENT-MODEL.md`, `CMS-SEO-REQUIREMENTS.md`, `ARCHITECTURE.md`), made on 2026-10-28 from the owner's other machine (`C:\Users\USER\KMD-Agency`, HEAD `a3623fd`). **That repository is not on this machine**, so it was not re-read for this report, and nothing was connected to its database or to the live KMD site. Anything not read in M0 is marked *unverified*. Nothing in the KMD repo has been modified.

## 1. What it is
KMD Agency (brand "Kwesi Moore Digital") is a **packaged, installable agency platform**: a public marketing site, a back-office portal, a client portal and commerce features in one Laravel application. It ships with an installer (`/install`), licence activation and an update system, and a release builder (`scripts/build-release.ps1`).

| Layer | Finding |
|---|---|
| Backend | Laravel 13.8, PHP 8.3 |
| Rendering | Inertia v3 + React 19 + TypeScript, Vite 8, Tailwind 4 (the public site and the admin share this stack) |
| Admin UI | Custom pages under `Pages/Portal/*`. It is not Nova or Filament |
| Access control | `spatie/laravel-permission`. Roles: Super Admin, Admin, Project Manager, Developer, Client. `manage-website` lets Admin and Super Admin edit site content. Others seen: `manage-products`, `manage-orders`, `view-analytics`, `manage-communications` |
| Database | MySQL (or SQLite), 98 migrations |
| Tests | 14 feature and 7 unit files, PHPUnit and Larastan. They were not run in M0, to avoid touching the local database |
| Hosting in its docs | Apache shared hosting (Hostinger), SSH, cron, optional queue worker |

## 2. What the admin lets an editor control (the "settings")
Single-row settings tables hold the brand-wide values. Content tables hold the records.

| Area | What is editable | Notes |
|---|---|---|
| **Site settings** (`site_settings`) | Brand and short name, light and dark logos, favicon, one accent colour, default theme, footer text and copyright, contact email, phone, WhatsApp, location and availability, default SEO, Google Analytics 4 ID. Social links in `social_links` | Single brand. Defaults are "Kwesi Moore Digital". The accent is one colour, while NexxBuild has six tokens plus dark variants |
| **Homepage** (`homepage_settings`) | Hero (eyebrow, two headline lines, copy, two buttons, image); work, trust, testimonial, FAQ and CTA sections with a visibility switch each; chosen project, testimonial and FAQ IDs; trust items; marquee images | Sections and their order are fixed. Why, process, capabilities, tech wall and products are only on/off toggles, with copy hardcoded in React |
| **Services** | Slug, name, tagline, descriptions, problem, outcomes (list), icon, image, status (draft, published, archived), featured, order, SEO | No fields for features, process steps or "what's included". The M5 plan adds them |
| **Projects and case studies** | Slug, name, summary, overview, challenge, strategy, results, image, featured, public flag plus publish date, order, external URL, role; categories, technologies, services; media (screenshot, logo, video, with alt and caption); ordered content blocks (gallery, image and text, full-bleed image, metrics, testimonial, timeline, CTA, custom) | One record is both project and case study. The same table also holds client-portal data (`budget`, `internal_notes`, `client_id`), so a public feed must be an allow-list |
| **Testimonials** | Author, role, company, avatar, quote, rating, featured, status, linked subject, logo, source | |
| **FAQs** | Question, answer, status, order, global or attached to one service | |
| **Blog (Insights)** | Posts, categories, tags, authors, featured image with alt text, excerpt, reading time, status, publish date, RSS feed | |
| **Navigation** | Label, link, group (default primary), external, new tab, order, active | One flat level. No mega-menu or nesting |
| **Pages** | Template-based pages (About, legal) | |
| **SEO** (`seo_meta`, on any content type) | Title, description, canonical URL, social image, robots. Also generated sitemap, robots.txt and llms.txt | No separate social title or description, no redirect manager, no publish checks, no breadcrumbs, no JSON-LD |
| **Media library** | Uploads with alt text, title, caption, thumbnails, WebP and AVIF variants, 50 MB cap, fallback for hosts without symlinks | |
| **Enquiries** | (a) `contact_submissions` via `POST /contact`, 5 per minute. (b) **Form Builder** (forms, steps, fields with validation and conditional logic, submissions) via `POST /forms/{slug}/submit`, 10 per minute, optional reCAPTCHA, admin and confirmation emails. A multi-step "start a project" form is already seeded | The plan reuses the Form Builder rather than the simple table |
| **Email and messaging** | Email settings, templates and logs, SMS settings | Enquiry notifications already exist |
| **Security** | CSRF on web routes, named throttles, reCAPTCHA setting, two-factor challenge, an installed-application guard | |
| **Caching** | A `FlushesContentCache` concern clears the Laravel cache when content changes | Whether it also clears a CDN is unverified |

## 3. What it does not have (why it cannot feed NexxBuild as it is)
1. **No JSON content API.** The public pages are Inertia responses. The only JSON endpoint is `GET /search`.
2. **Single brand.** Pointing NexxBuild at the live KMD database would mix NexxBuild content with real KMD client data.
3. **Host constraint.** It is documented for Apache shared hosting. Running Node there is unverified (moot now: NexxBuild runs on the Hostinger VPS).
4. **SEO gaps**: social title and description, redirects, publish quality checks, a deliberate content-updated date, breadcrumbs, structured data, enquiry attribution (source, landing page, UTM).
5. **Fixed homepage sections** and a flat navigation.

## 4. The decision already taken, and what M5 builds
- **Separate instance, never the live KMD database** (`ARCHITECTURE.md` decision 1). NexxBuild gets its own Laravel installation and database, made with the existing installer. The KMD production site and database stay untouched.
- **Additive Laravel changes only**, in the NexxBuild instance: a read-only `/api/public/*` with allow-list serialisers; extra service columns (`features`, `process_steps`, `whats_included`, hero heading and copy); an optional `homepage_blocks` column; OG title and description, a redirects table, publish checks and a `content_updated_at`; a signed publish hook that calls the frontend's `POST /api/revalidate`; tests proving a draft or private field never appears.
- **Not changed:** portal routes, authentication, client portal, commerce, licensing and the update system.
- **Publication rules the API must apply:** service `status = published`; project `is_public = 1 AND published_at <= now()`; posts and pages `status = published AND published_at <= now()`; testimonials and FAQs `status = published`; navigation, trust items and social links `is_active = 1`. Anything else returns 404, never 403.
- **Enquiries:** a "NexxBuild project enquiry" Form Builder form (name, work email, company, project type, budget, timeline, description, link). The frontend will post through its own route handler, so there is no cross-origin call and no Laravel address in the browser.

## 5. Not verified in M0
Whether the cache flush reaches a CDN; how Inertia server-rendered text affects SEO; the full list of seeded permission names; whether the Hostinger shared plan can run Node; and test pass or fail status.

## 6. Risks for NexxBuild
Brand and data mixing (mitigated by a separate instance); a public API that leaks private project or enquiry data (mitigated by allow-lists and per-endpoint tests); stale pages after publishing (signed revalidate hook plus a 10-minute fallback); a second Laravel deployment to licence, update and back up.
