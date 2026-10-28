# CONTENT-MODEL — mapped to the existing admin

Legend: **Reuse** = existing table/model as-is; **Extend** = add columns; **New** = new structure.
Source for "exists": `ADMIN-AUDIT.md` (migrations read directly).

| Content type | Decision | Existing model | Fields to add |
|---|---|---|---|
| Global settings | Reuse | `SiteSetting`, `SocialLink` | NexxBuild values only. Optionally a json `brand_tokens` field if the admin should edit colours (not needed for v1: tokens live in code) |
| Navigation | Reuse | `NavigationItem` (flat, `group`) | None for v1. Nested menus would be **Extend** (`parent_id`) |
| Footer | Reuse | `site_settings.footer_*` + `navigation_items` with `group = footer-*` | Confirm footer groups in the React footer |
| Homepage | Extend | `HomepageSetting` (fixed sections) | Option A: keep fixed sections and add hero image and secondary copy fields. Option B: add `homepage_blocks` json (ordered list of `{type, visible, data}`) from an approved set |
| Services | Extend | `Service` | `features` json, `process_steps` json, `whats_included` json, `hero_heading`, `hero_copy` (nullable) |
| Projects | Reuse | `Project` (+ categories, technologies, services, media, sections) | None. Public serializer allow-list only |
| Case studies | Reuse (flag optional) | `Project` with `challenge/strategy/results` + `ProjectSection` | Optional `is_case_study` boolean to list them separately. Optional `client_background`, `outcomes_summary` |
| Testimonials | Reuse | `Testimonial` | None. Rule: only publish genuine, attributable quotes |
| FAQs | Reuse | `Faq` (global or per `faqable`) | None |
| Insights | Reuse | `Post`, `PostCategory`, `PostTag` | None |
| Pages (About, Process, Privacy, Terms) | Reuse | `Page` (`template`, content) | A `process` and `about` template if the layouts differ |
| Enquiries | Reuse | Form Builder: `Form`, `FormStep`, `FormField`, `FormSubmission` | Seed a "NexxBuild project enquiry" form: name, work email, company, project type (select), budget (select), timeline (select), description, reference URL. Use `conditional_logic` for follow-ups |
| SEO | Reuse | `SeoMeta` (morph) | None |
| Media | Reuse | `Media` | None |
| Trust strip | Reuse | `TrustItem` | Only real clients/credentials. Empty is valid |

## Publication rules

| Model | Public when |
|---|---|
| Service | `status = published` |
| Project | `is_public = 1 AND published_at <= now()` |
| Post / Page | `status = published AND published_at <= now()` |
| Testimonial, FAQ | `status = published` |
| NavigationItem, TrustItem, SocialLink | `is_active = 1` |

## Relationships to expose

Project to Services, Technologies, Categories (existing pivots). Service to FAQs (morph). Testimonial to Project (morph subject). Post to Category/Tags/Author.

## Homepage sections mapped to fields

| Section | Dynamic? | Fields | Supported today |
|---|---|---|---|
| Hero | Yes | eyebrow, 2 headline lines, copy, 2 CTAs, image | Yes (`hero_*`, `hero_image`) |
| Trust strip | Yes | name, icon, description | Yes (`trust_items`) |
| Featured work | Yes | picked project IDs | Yes (`work_project_ids`) |
| Services overview | Yes | featured services | Yes (`Service.is_featured`) |
| Why NexxBuild | Partly | heading, 3 to 4 points | **No.** Hardcoded in React today. Needs blocks or a new json field |
| Process | Partly | steps | **No.** Same as above |
| Technology | Yes | technologies | Yes (`technologies`) |
| Selected case study | Yes | one project ID | Partial. Needs `case_study_project_id` |
| Testimonials | Yes | picked IDs | Yes (`testimonial_ids`) |
| FAQ | Yes | picked IDs | Yes (`faq_ids`) |
| Final CTA | Yes | heading, copy, button | Yes (`cta_*`) |

**Recommendation:** add one json column `homepage_blocks` for Why/Process/Selected case study and ordering, with a fixed schema per block type. This is a controlled page builder as the blueprint asked.

## Rules

- No fabricated testimonials, metrics or client names. An empty section is hidden, not filled.
- Enquiry details are never returned by any public endpoint.
