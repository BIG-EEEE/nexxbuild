# PROJECT-SCOPE

## Business objective
Turn visitors into qualified project enquiries for NexxBuild, a software, web and AI-automation agency. Tagline: *Built for What's Next.* Descriptor: *Software / Web / Automation.*

## Primary conversion goal
A completed project enquiry (name, work email, project type, budget band, timeline, description). Secondary: viewing work, reading a case study, booking a conversation.

## Audience (to confirm in M1)
1. Small and medium business owners who need a better website or e-commerce.
2. Operators who need custom software, portals, or internal tools.
3. Teams exploring AI and workflow automation.

## In scope
- Public website: Home, Services (overview and 6 to 7 detail pages), Work (list, project, case study), About, Process, Contact / Start a project, FAQ, Insights (optional), Privacy, Terms, 404.
- Design system built from the supplied brand kit.
- Next.js frontend consuming a Laravel content API.
- Admin-managed content through the existing KMD Agency admin (separate instance).
- Enquiry pipeline with spam protection and notifications.
- SEO: metadata, sitemap, robots, Open Graph, truthful structured data.

## Out of scope for v1
- Client portal, e-commerce and licensing features of the KMD platform (present in the admin, unused on the NexxBuild public site).
- Pricing pages, unless confirmed.
- Multi-language.
- Rebranding or logo changes.

## Constraints
- Do not alter the live KMD Agency site or its database.
- Do not commit font binaries to a public repo (Fontshare FFL). SlimKing licence unconfirmed.
- No fabricated clients, testimonials or metrics. Sections without real material are hidden.
- Hosting for the frontend is undecided and gates the deployment architecture.

## Open questions for the owner
1. Where will the public site be hosted (Node-capable or static/PHP only)?
2. Separate Laravel instance for NexxBuild (recommended) or another arrangement?
3. Which real projects, client names and testimonials may be shown?
4. Final service list: all 7 categories, or a smaller set of well-defined ones?
5. Is a blog / Insights section in v1?
6. Production domain, email addresses for enquiries, analytics choice.
7. Source and licence for SlimKing.
