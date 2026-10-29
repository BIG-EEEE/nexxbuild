# M1-DECISIONS-AND-OPEN-QUESTIONS

Status key: **Open** needs the owner; **Assumed** documented assumption, can proceed; **Decided** owner decided in this session.

| ID | Decision | Why it matters | Recommended | Approval | Status |
|---|---|---|---|---|---|
| D-01 | Hostinger VPS plan, RAM, CPU, storage, OS | Sizes Next.js, Laravel and MySQL | Choose after confirming other workloads on it | Yes | Open |
| D-02 | Other apps on the VPS | Shared failure and resources | Separate site, or isolate with limits | Yes | Open |
| D-03 | Production domain and DNS | URLs, canonicals, email | Apex or www, one canonical | Yes | Open |
| D-04 | Staging subdomain | Safe testing, `noindex` | `staging.` with HTTP auth | No | Assumed |
| D-05 | Admin hostname | Security, indexing | `admin.<domain>`, `noindex`, restricted | Yes | Open |
| D-06 | Target markets | Keywords, content, local SEO | Ghana plus international, validated by data | Yes | Open |
| D-07 | Approved services | Claims | The six listed in `CONTENT-STRATEGY.md` | Yes | Open |
| D-08 | Approved projects and client names | Proof | Afrimall, Cadence Storefront, Qavero, Photonnic | Yes | **Decided** (projects chosen); client permission still open |
| D-09 | Permission to publish screenshots | Legal and trust | Written approval per client | Yes | Resolved 2026-10-29: the owner states that every project was approved by its client and that the owner was the sole developer, so the owner has the right to publish all four. No separate written approvals are held in this repo. |
| D-10 | Testimonials | Credibility | Use only approved quotes. Two exist (Afrimall, one generic) | Yes | Open |
| D-11 | Contact email | Enquiries | A domain email | Yes | Open |
| D-12 | Analytics platform | Privacy, consent | Cookie-free tool plus Search Console | Yes | Open |
| D-13 | Search Console ownership | Access | Owner account | Yes | Open |
| D-14 | Blog launch timing | Thin-content risk | Hide until 3 quality articles | Yes | Assumed |
| D-15 | Font licensing | Legal | Clash Grotesk and Pilcrow Rounded under FFL; SlimKing licence file missing | Yes | Owner states licences held; keep files out of git |
| D-16 | Visual direction | Build cost | Direction A (Ohio shell, NexxBuild brand) | Yes | **Decided** by owner; B and C not rendered |
| D-17 | Conversion workflow | Lead handling | Form Builder form, email plus CMS status | Yes | Assumed |
| D-18 | SEO tooling budget | Data quality | Start with free first-party tools | Yes | Open |
| D-19 | Content capacity | Quality | One strong page or article per month | Yes | Open |
| D-20 | Outreach owner | Link work | Name one person | Yes | Open |
| D-21 | Technology logo usage | Brand terms | Official logos are shown to identify technologies used. Check each brand's guidelines before launch | Yes | Open |
| D-22 | Presenting KMD-built work as NexxBuild's | Accuracy of claims | Confirm the relationship between the two brands and credit accordingly | Yes | Resolved 2026-10-29: the owner states they were the sole developer of the projects, so no separate credit is needed. |
| D-23 | Paid services | Cost | None required for M2 | No | Assumed |
| D-24 | Default colour theme | First impression and brand feel | Dark first for all visitors; light opt-in via the toggle, not driven by the system setting | Yes | **Decided** by owner |

Do not block M2 on D-18 to D-20 or D-23.

## Update 2026-10-29 (M4): publication safeguard in code
The four project pages exist (`/work/[slug]`) but every project record is `status: "review"`. In production a review record has no page (404), no card, no link, no screenshot and no sitemap entry; it is visible only in a non-production preview (`CONTENT_PREVIEW=true`). **D-09 (permission to publish screenshots) and D-22 (credit for KMD-built work) are still open and now gate the public portfolio pages.** To publish a project, record the permission here, then change that record's status to `published` in `frontend/src/content/projects.ts`. The approved homepage still shows the four projects (owner instruction of 2026-10-28); whether to keep that while the pages are hidden is an owner decision (`M4-IMPLEMENTATION-REPORT.md`, section 12).

## Update 2026-10-29 (later): projects published on the owner's instruction
The owner instructed in chat that the homepage link to the new pages and that the work be deployed. The four projects were therefore switched to `published`. **D-09 and D-22 remain open: no written client or reviewer permission is recorded.** The pages can be withdrawn at any time by setting a project's status back to `review` in `frontend/src/content/projects.ts`.

## Update 2026-10-29: repository split

The owner chose to keep two lines of work. `Prince20200/Nexxbuild` `main` is the line Prince's AI develops and is what runs on the VPS. The owner's own design of the inner pages (one header, footer and stylesheet generated from the M1 homepage by `frontend/scripts/build-m1-pages.mjs`) lives only in `BIG-EEEE/nexxbuild`, branch `design-inner-pages`, and is not merged into or pushed to Prince's repo. The owner may swap it in later.
