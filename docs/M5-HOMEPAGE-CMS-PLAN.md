# M5: the homepage and the CMS (audit, limitation, and a plan)

**Status: the CMS does not control the homepage. M5 did not change it.** The homepage is the owner-approved mockup, served unchanged from `frontend/public/m1/index.html` (rewrite `/` to `/m1/index.html` in `next.config.ts`). Nothing in M5 touches that file. This document records what depends on content, so the gap is explicit and the next step is small and safe.

## 1. What the homepage contains that could come from the CMS
| Block | Today | Source it could use | Notes |
|---|---|---|---|
| Announcement bar messages | text in the HTML | site settings (new field) | short, rarely changes |
| Header and footer links | text in the HTML; the inner pages use `config/navigation.ts` | `/api/v1/navigation` | the two already drift: `About us` is in the nav but its page is not built |
| Services (bento, footer list) | titles and links in the HTML | `/api/v1/services` | links already point at `/services/<slug>` |
| Selected work (four projects) | titles, images, links in the HTML | `/api/v1/projects` | **hidden until permission is recorded** in the CMS, while the static homepage still shows them |
| Technology tiles | official logos in the HTML | `/api/v1/technologies` | |
| Reviews (two real KMD Google reviews) | text in the HTML | testimonials | a review is real only with a recorded source and permission (D-10) |
| Contact email, phones | text in the HTML and `config/site.ts` | `/api/v1/site` | now one record in the CMS |
| Hero, process steps, "why" copy, footer statement | text in the HTML | a homepage-blocks field (not built) | the fixed KMD homepage settings do not match this layout |

## 2. Why M5 stops here
1. The homepage is **not a React page**; it is static HTML with embedded scripts and a three.js scene. There is nothing to bind a CMS field to without editing the approved file.
2. The owner confirmed the mockup is final; "preserve the approved appearance" is a hard constraint.
3. KMD's `homepage_settings` model describes a different layout (hero with a founder photo, fixed section toggles). Mapping it onto this page would be new design work, not integration.
4. A half-connected homepage is worse than an honest one: an editor would change a field and see nothing, or see the homepage disagree with the inner pages.

## 3. Recommended path (post-M5, small steps, each verifiable)
**Option D, server-side substitution (recommended).**
1. Mark the dynamic regions in `m1/index.html` with inert `data-cms="services"` style attributes and a comment fence. No visible change; a pixel-diff test proves it.
2. Replace the static rewrite for `/` with a route handler that reads the HTML once, fetches the API content (tagged cache, same tags `services`, `projects`, `sitemap`), and replaces only the fenced regions with markup produced by small functions that reproduce the existing markup exactly. If the API fails it serves the HTML as shipped (the fixtures-equivalent), so the homepage can never be blank.
3. Acceptance: the rendered `/` with CMS content equal to today's text is byte-identical to the static file apart from the fenced regions; a visual diff at 390 and 1440 px in both themes shows no change; an edit in the admin appears on `/` after the signed revalidation; unpublished or unapproved records never appear; the pause control, reduced motion and theme key (`nx-theme`) are untouched.
4. Do the blocks in this order: contact details and footer, services, navigation, technologies, then work and reviews (the last two need recorded permission first).

Rejected: client-side fetching into the static page (flash of old content, no SEO), and rebuilding the homepage in React (large, risks the approved design).

## 4. Until then
- Treat the homepage as code: edit `m1/index.html` and deploy. Say so to editors.
- Change contact details in **two** places for now: the CMS (site settings) and the static footer. They are equal today (`enquiries@`, `sales@nexxbuild.org`, the two numbers).
- The admin "Homepage" screen inherited from KMD edits a KMD layout that NexxBuild does not render. **Do not use it**; it is not read by any API endpoint. Hide it from the menu for non-super-admins when the admin is restyled.
