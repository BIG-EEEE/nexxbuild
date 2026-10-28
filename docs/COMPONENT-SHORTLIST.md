# COMPONENT-SHORTLIST

Sources reviewed in M1. Licence notes are from the projects' own statements; confirm before shipping.

| Component | Source | Status | Use |
|---|---|---|---|
| Orbiting Circles | Magic UI (MIT), source read | Replaced | Superseded by the Qavero globe at the owner's request |
| Marquee | Magic UI (MIT), source read | Used | Announcement bar and product strip patterns |
| Testimonial wall ("wall of love") | Magic UI home page, observed live | Ported as pattern | Four staggered columns, avatar, name, check, meta, icon, optional image, fade and "Show more" |
| Icon Cloud | Magic UI (MIT), file downloaded, not read | Candidate | Alternative to the globe if three.js weight is a problem |
| Hero icon stack | Mobbin Framer template, observed live | Ported as pattern | Cycling tile stack above the headline with tech logos |
| Tech globe | Qavero `hero-globe.tsx` (owner's code) | Ported | Stack section, no scatter |
| Header, announcement bar, product strip, feature strip | Ohio demo, observed live | Ported as pattern | See `OHIO-REFERENCE.md` |
| Other Magic UI components (Bento Grid, Animated Beam, Border Beam, Number Ticker) | Not reviewed | Open | Review only if a section needs them |
| EasyUI components | `Desktop/easyui-components` (owner's files) | Not used yet | Review in M2 for form and menu components |
| 21st.dev | MCP and skills installed | Not used yet | Search for form, FAQ and pricing components in M2 |

Rule: patterns are rebuilt in our own code with brand tokens. No third-party images, copy or brand assets are reused.
