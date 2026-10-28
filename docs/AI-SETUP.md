# AI-SETUP: environment, skills, MCP servers and links

This guide is for an AI coding assistant (Claude Code or similar) working with **Prince** on NexxBuild. It lists what the project owner (BIG-EEEE) used, with sources, so you can reproduce the same toolkit.

> **Rule for the assistant:** show the human the list below and get a clear yes **before installing anything, adding an MCP server, or running a downloaded script**. Installing skills and MCP servers gives them access to the machine and your tools. Never paste API keys or tokens into files in this repo.

No secrets are stored in this repo. Where a service needs a key, create **your own** account and key.

## 1. Prerequisites
| Tool | Needed for | Check |
|---|---|---|
| Git | clone, commit | `git --version` |
| Node.js 22 | preview scripts, Playwright, `rea`, skills CLI | `node -v` |
| Python 3 | the local preview server | `python --version` |
| Google Chrome | screenshots, scans | installed normally |
| ffmpeg (optional) | image and video processing | `ffmpeg -version` |
| GitHub CLI `gh` (optional) | repo work | `gh auth status` |

## 2. Get the project and run the preview
```bash
git clone https://github.com/Prince20200/Nexxbuild.git
cd Nexxbuild/design/m1
python -m http.server 8765
# open http://127.0.0.1:8765/direction-a/index.html
```
The page plays a 3.6 second opener, then the homepage. Click or press Esc to skip. To view on a phone on the same Wi-Fi, use the computer's local IP: `http://<ip>:8765/direction-a/index.html` (Windows Firewall may ask to allow Python on private networks).

Fonts: the page uses `design/m1/fonts-open/` (committed). Anything under `design/m1/_fonts/` is gitignored and not part of the repo.

## 3. Skills
### 3a. Bundled in this repo (`ai-setup/skills/`)
`web-designer` and `app-designer` were installed from zip files by the owner and have no public source, so they are included here **without their `node_modules`**. To use them:
```bash
# Claude Code, user level
mkdir -p ~/.claude/skills && cp -r ai-setup/skills/* ~/.claude/skills/
cd ~/.claude/skills/web-designer && npm install      # installs playwright-core
node scripts/doctor.mjs --fix                        # checks Node, Chrome, renders a test page
cd ../app-designer && npm install
```
(Windows: copy to `%USERPROFILE%\.claude\skills\`.)

### 3b. Public skills (install from their repos)
The owner installed these with the open `skills` CLI (`npx skills add <github-owner/repo>`). Run the command, review what it adds, then pick the skills you need.
| Source repo | Skills the owner has | Relevance here |
|---|---|---|
| https://github.com/pbakaus/impeccable | `impeccable` (design critique, polish, detector CLI) | **High** |
| https://github.com/leonxlnx/taste-skill | `design-taste-frontend`, `high-end-visual-design`, `minimalist-ui`, `redesign-existing-projects`, `full-output-enforcement`, `brandkit`, others | **High** |
| https://github.com/nextlevelbuilder/ui-ux-pro-max-skill | `ui-ux-pro-max`, `design-system`, `ui-styling`, `brand`, `banner-design`, `slides` | **High** |
| https://github.com/emilkowalski/skill | `apple-design`, `animate`, `animation-vocabulary`, `emil-design-eng`, `improve-animations`, `review-animations` | **High** (motion rules) |
| https://github.com/heygen-com/hyperframes | `hyperframes*`, video skills | Optional (video only) |
```bash
npx skills add pbakaus/impeccable
npx skills add leonxlnx/taste-skill
npx skills add nextlevelbuilder/ui-ux-pro-max-skill
npx skills add emilkowalski/skill
```
Verify the exact CLI syntax in each repo's README before running.

### 3c. 21st.dev skills
`21st-ui-build`, `21st-ui-explore`, `21st-ui-review`, `21st-cli-use`, `21st-ai` and others come with the 21st CLI: https://21st.dev (npm package `@21st-dev/cli`). Component **code retrieval is paid per use**; searching and previews are free.

## 4. MCP servers
The owner has these four at user level (names only, no keys here):
| MCP server | What it gives | Where to get it |
|---|---|---|
| `21st` | search the 21st.dev component, theme and template catalogue | https://21st.dev (endpoint `https://21st.dev/api/mcp`; needs your own account/key) |
| `magic` | 21st "Magic" UI generation | https://21st.dev (follow its MCP install page) |
| `rea` | reverse-engineering: capture and analyse web pages, bundles, binaries | `npm install -g rea-agents` then `rea setup --client claude_code --dry-run` and, after review, `rea setup --client claude_code --yes` |
| `designmd` | design systems catalogue | https://www.designmd.co/pro (needs your own licence token) |

Add an HTTP MCP server to Claude Code with `claude mcp add --transport http <name> <url>`, or follow each service's own instructions. **Claude in Chrome** (browser automation extension) is optional and installed from the Chrome Web Store. Connectors such as Gmail, Google Drive, Framer, WordPress.com and Mobbin are account-level and not needed for the repo.

### `rea` usage that worked on this project
`rea capture-browser-scenario <json>` with:
```json
{"browser":{"mode":"launch","executable_path":"<path to chrome.exe>"},
 "start_url":{"url":"https://magicui.design/#testimonials"},
 "actions":[{"step_id":"settle","action":"wait_for_timeout","duration_ms":7000}],
 "capture":{"at_end":["url","dom"]}}
```
The DOM artifact is the fully rendered page, which is how Magic UI's testimonial card markup was read.

## 5. Links used in M1
**Design references (observed, not copied):**
- Ohio theme demo (header and homepage structure): https://ohio.clbthemes.com/
- Magic UI (testimonial wall, orbiting circles, marquee; MIT): https://magicui.design/ (component sources: `https://magicui.design/r/<name>.json`)
- EasyUI (stepper, peek card, avatar stack, glyph matrix; MIT): https://easyui.site/ and https://github.com/Surajmaurya1/easyui
- Mobbin Framer template (stacked icon tiles in the hero): https://mobbin.framer.media/
- 21st.dev catalogue (inspiration, paid code): https://21st.dev/

**Assets and data:**
- Technology logos: https://cdn.jsdelivr.net/gh/devicons/devicon/icons/<name>/<name>-original.svg and https://cdn.simpleicons.org/<slug>
- Typeface: Bricolage Grotesque (SIL OFL), Google Fonts
- three.js 0.165.0 (vendored in `design/m1/vendor/`), source: https://github.com/mrdoob/three.js
- Project sources: Photonnic https://github.com/BIG-EEEE/photonnic (public, no licence file yet); Qavero live landing page https://qavero.destinyfamily.org/ ; Afrimall, Cadence Storefront and KMD Agency are private repos owned by BIG-EEEE and are **not** part of this repo.

## 6. Verify your work
```bash
# page scan and screenshots at phone and desktop widths (wait for the opener to finish)
node ~/.claude/skills/web-designer/scripts/shoot.mjs http://127.0.0.1:8765/direction-a/index.html --widths 390,1440 --wait 8000 --out design/m1/shots/a
# cross-platform matrix (Windows scaling, Firefox, Safari, reduced motion, High Contrast, 320px)
node ~/.claude/skills/web-designer/scripts/matrix.mjs http://127.0.0.1:8765/direction-a/index.html --out design/m1/shots/a/matrix
# Impeccable design detector
npx impeccable detect design/m1/direction-a/index.html
```
Known, accepted results: one hue-family warning (technology logos keep their brand colours), a marquee-clipping note (announcement bar), and a few intentional Impeccable items (hidden hero-stack logos, marquees, a workflow-illustration dot). One scan flag about the "Project details" buttons being covered when focused could not be reproduced by hand and is still open.

## 7. Safety and permissions
- Do not commit secrets, tokens, or font binaries. Fontshare fonts (Clash Grotesk, Pilcrow Rounded) cannot be redistributed. SlimKing has no licence text.
- The owner states they hold licences for the supplied brand kit and third-party material; do not redistribute it beyond this private repo.
- Client screenshots and the two review quotes need recorded permission before the site is public (decisions D-09, D-22 in `docs/M1-DECISIONS-AND-OPEN-QUESTIONS.md`).
- Do not touch the KMD Agency repository or its database.

## 8. Where things stand
M0 and M1 are delivered for owner review; M2 is blocked on the approvals in `docs/M1-REPORT.md` (Direction A, review and attribution questions, hosting and domain decisions D-01 to D-07, font and background deviations). Start with that report.
