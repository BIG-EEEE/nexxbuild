#!/usr/bin/env node
/**
 * Builds the inner pages (/services, /services/:slug, /work, /work/:slug, /contact) as static HTML from
 * the M1 homepage itself, so they can never drift from it.
 *
 * Single source of truth: public/m1/index.html. This script reads it and reuses, unchanged:
 *   the stylesheet, the announcement bar, header, full-screen menu, theme toggle, footer, back-to-top,
 *   the process stepper, the services bento, and the closing call to action.
 * Page content comes from the typed content files in src/content (the same data the CMS will replace).
 *
 * Run after editing public/m1/index.html or src/content/*:   node scripts/build-m1-pages.mjs
 * Output (committed, served by the rewrites in next.config.ts): public/m1/pages/**
 *
 * Needs Node 22+ (it imports the TypeScript content files directly). No other dependencies.
 */
import fs from "node:fs";
import path from "node:path";
import { fileURLToPath, pathToFileURL } from "node:url";

const root = path.resolve(path.dirname(fileURLToPath(import.meta.url)), "..");
const pub = path.join(root, "public");
const m1 = path.join(pub, "m1");
const outDir = path.join(m1, "pages");
const SITE = "https://nexxbuild.org";

const src = fs.readFileSync(path.join(m1, "index.html"), "utf8").replace(/\r\n/g, "\n");
const warn = (m) => console.warn("  ! " + m);

/* ---------------------------------------------------------------- extract from the homepage */
const must = (re, what) => {
  const m = src.match(re);
  if (!m) throw new Error(`index.html: could not find ${what}`);
  return m[0];
};
const css = src.match(/<style[^>]*>([\s\S]*?)<\/style>/)[1];
const barIdx = src.indexOf('<div class="bar"');
const headIdx = src.indexOf('<header class="head">');
const mainIdx = src.indexOf("<main>");
if (barIdx < 0 || headIdx < 0 || mainIdx < 0) throw new Error("index.html: chrome markers not found");
const barHtml = src.slice(barIdx, headIdx).trim();
const topHtml = src.slice(headIdx, mainIdx).trim(); // header, menu, theme toggle, "follow us" label
const footHtml = src.slice(src.indexOf('<footer class="foot">'), src.indexOf("</footer>") + 9);
const totopHtml = must(/<button class="totop"[\s\S]*?<\/button>/, "back-to-top button");
const stepperHtml = must(/<section id="process"[\s\S]*?<\/section>/, "process stepper");
const finalHtml = must(/<section id="contact"[\s\S]*?<\/section>/, "closing call to action");
const servicesSec = must(/<section id="services"[^>]*>[\s\S]*?<\/section>/, "services bento");
const BTN_ICON = must(/<a class="btn btn-a"[\s\S]*?<\/a>/, "primary button").match(/<span class="ic">[\s\S]*?<\/span>/)[0];
const ARROW = must(/<svg class="ar"[\s\S]*?<\/svg>/, "arrow icon").replace(/width="14" height="14"/, 'width="20" height="20"');
const ARROW_SM = ARROW.replace('width="20" height="20"', 'width="14" height="14"');

const scripts = [...src.matchAll(/<script>([\s\S]*?)<\/script>/g)].map((m) => m[1]);
const pick = (marker) => {
  const s = scripts.find((b) => b.includes(marker));
  if (!s) warn(`script block with "${marker}" not found`);
  return s ?? "";
};
const chromeJs = [
  pick("nx-theme"), // theme toggle
  pick("getElementById('burger')"), // reveals + full-screen menu + scrollspy
  pick("bar-track"), // announcement bar speed
  pick("getElementById('totop')"),
  pick("getElementById('pausebtn')"),
  pick('a[href^="#"]'),
  pick("document.querySelector('.mega')"), // footer wordmark fit
  pick("getElementById('stp')"), // process stepper + card spotlight
].join("\n");

/* ---------------------------------------------------------------- content */
const load = async (f) => import(pathToFileURL(path.join(root, "src/content", f)).href);
const { serviceFixtures } = await load("services.ts");
const { projectFixtures } = await load("projects.ts");
const { technologies } = await load("technologies.ts");
const services = serviceFixtures.filter((s) => s.status === "published").sort((a, b) => a.order - b.order);
const projects = projectFixtures.filter((p) => p.status === "published").sort((a, b) => a.order - b.order);
const svcBySlug = new Map(services.map((s) => [s.slug, s]));
const techById = new Map(technologies.map((t) => [t.id, t]));
if (services.some((s) => s.process)) warn("a service has a custom process; the homepage stepper is used for all");

/* ---------------------------------------------------------------- helpers */
const esc = (s) => String(s ?? "").replace(/&/g, "&amp;").replace(/</g, "&lt;").replace(/>/g, "&gt;").replace(/"/g, "&quot;");
const json = (o) => JSON.stringify(o).replace(/</g, "\\u003c");
const btn = (href, label) => `<a class="btn btn-a" href="${href}">${BTN_ICON}${esc(label)}</a>`;
const btnS = (href, label) => `<a class="btn btn-s" href="${href}">${esc(label)}${ARROW_SM}</a>`;
const fileOk = (url) => {
  const ok = fs.existsSync(path.join(pub, url.replace(/^\//, "")));
  if (!ok) warn(`missing image ${url}`);
  return ok;
};

/** The homepage chrome, with in-page anchors turned into real links for pages other than the homepage. */
function chrome(current) {
  const fix = (html) =>
    html
      .replace(/href="#">Process</g, 'href="/#process">Process<')
      .replace(/href="(#[^"]*)"/g, (m, h) => {
        if (h === "#") return 'href="/"';
        const map = { "#services": "/services", "#work": "/work", "#contact": "/contact" };
        return `href="${map[h] ?? "/" + h}"`;
      });
  let top = fix(topHtml);
  if (current) top = top.replace(new RegExp(`(<nav class="nav"[\\s\\S]*?<a href="/${current}")`), '$1 aria-current="page"');
  return { bar: barHtml, top, foot: fix(footHtml) };
}

function page({ title, desc, path: p, robots = "index,follow,max-image-preview:large", ld = [], current, body, extraJs = "", ogImage = "/og/og-image-1200x630.png" }) {
  const c = chrome(current);
  const fullTitle = title === "NexxBuild" ? title : `${title} | NexxBuild`;
  const url = SITE + p;
  return `<!doctype html>
<html lang="en" data-theme="dark" style="color-scheme:dark light">
<head>
<meta charset="utf-8">
<script>document.documentElement.classList.add("js");try{var v=localStorage.getItem("nx-theme");if(v==="light"||v==="dark")document.documentElement.dataset.theme=v}catch(e){}</script>
<meta name="viewport" content="width=device-width,initial-scale=1">
<link rel="preload" href="/m1/fonts-open/BricolageGrotesque-Variable.ttf" as="font" type="font/ttf" crossorigin>
<title>${esc(fullTitle)}</title>
<meta name="description" content="${esc(desc)}">
<link rel="canonical" href="${url}">
<meta name="robots" content="${robots}">
<meta property="og:type" content="website">
<meta property="og:site_name" content="NexxBuild">
<meta property="og:title" content="${esc(fullTitle)}">
<meta property="og:description" content="${esc(desc)}">
<meta property="og:url" content="${url}">
<meta property="og:image" content="${SITE}${ogImage}">
<meta name="twitter:card" content="summary_large_image">
<meta name="twitter:title" content="${esc(fullTitle)}">
<meta name="twitter:description" content="${esc(desc)}">
<meta name="twitter:image" content="${SITE}${ogImage}">
${ld.length ? `<script type="application/ld+json">${json(ld)}</script>` : ""}
<link rel="icon" type="image/svg+xml" href="/m1/assets/brand/favicon.svg">
<meta name="color-scheme" content="dark light">
<link rel="stylesheet" href="/m1/pages/m1.css">
<link rel="stylesheet" href="/m1/pages/inner.css">
</head>
<body class="pg">
${c.bar}

${c.top}

<main>
${body}
</main>

${c.foot}
${totopHtml}
<script>
${chromeJs}
</script>
${extraJs ? `<script>\n${extraJs}\n</script>` : ""}
</body>
</html>
`;
}

const crumbsHtml = (items) =>
  `<nav class="crumbs" aria-label="Breadcrumb"><ol>${items
    .map((c, i) => (i === items.length - 1 ? `<li aria-current="page">${esc(c.name)}</li>` : `<li><a href="${c.href}">${esc(c.name)}</a></li>`))
    .join("")}</ol></nav>`;
const breadcrumbLd = (items) => ({
  "@context": "https://schema.org",
  "@type": "BreadcrumbList",
  itemListElement: items.map((c, i) => ({ "@type": "ListItem", position: i + 1, name: c.name, item: SITE + c.href })),
});

const hero = ({ crumbs, chip, title, lead, actions, shot }) => `<section class="ph"><div class="wrap">
${crumbsHtml(crumbs)}
${chip ? `<span class="chip"><i></i>${esc(chip)}</span>` : ""}
<h1>${esc(title)}</h1>
${lead ? `<p class="sub">${lead}</p>` : ""}
${actions ? `<div class="cta">${actions}</div>` : ""}
${shot ?? ""}
</div></section>`;

const shotFig = (img, alt) => `<figure class="ph-shot"><img src="${img}" alt="${esc(alt)}" decoding="async"></figure>`;

const section = (id, title, sub, inner, cls = "") =>
  `<section${id ? ` id="${id}"` : ""}${cls ? ` class="${cls}"` : ""}><div class="wrap">
<h2 class="sec-h">${esc(title)}</h2>${sub ? `\n<p class="sec-p">${esc(sub)}</p>` : '\n<p class="sec-p" aria-hidden="true" style="margin-bottom:24px"></p>'}
${inner}
</div></section>`;

const techChips = (items, label) => {
  const chips = items
    .map((it) => {
      const t = techById.get(it.id);
      const name = it.label ?? t?.name ?? it.id;
      const logo = t?.logo && fileOk(t.logo) ? `<img src="${t.logo}" alt="" width="28" height="28" loading="lazy">` : `<i aria-hidden="true">${esc(name.charAt(0))}</i>`;
      return `<li class="tc">${logo}<span>${esc(name)}</span></li>`;
    })
    .join("");
  return `<ul class="tech" aria-label="${esc(label)}">${chips}</ul>`;
};

const projectCard = (p) => {
  const names = p.services.map((s) => svcBySlug.get(s)?.name).filter(Boolean);
  const cover = fileOk(p.cover.url) ? `<div class="im"><img decoding="async" loading="lazy" width="${p.cover.width}" height="${p.cover.height}" src="${p.cover.url}" alt="${esc(p.cover.alt)}"></div>` : "";
  return `<article class="w">${cover}<div class="tx"><small>${esc(p.category)}</small><h3><a class="tl" href="/work/${p.slug}">${esc(p.name)}${ARROW}</a></h3><p>${esc(p.summary)}</p>${names.length ? `<p class="meta">${names.map(esc).join(" · ")}</p>` : ""}</div></article>`;
};

const faqHtml = (items) =>
  `<div class="faq">${items.map((f, i) => `<details${i === 0 ? " open" : ""}><summary>${esc(f.question)}</summary><p>${esc(f.answer)}</p></details>`).join("")}</div>`;

const finalCta = finalHtml.replace('<section id="contact"', '<section id="cta"'); // the homepage's own closing block (id renamed so the header's scroll-spy ignores it)

/* ---------------------------------------------------------------- pages */
const write = (rel, html) => {
  const f = path.join(outDir, rel);
  fs.mkdirSync(path.dirname(f), { recursive: true });
  fs.writeFileSync(f, html);
  console.log("  wrote pages/" + rel, `(${Math.round(html.length / 1024)} KB)`);
};
fs.rmSync(outDir, { recursive: true, force: true });
fs.mkdirSync(outDir, { recursive: true });

// Shared assets: the homepage's own stylesheet (extracted, so it is the same bytes) and the inner-page layer.
fs.writeFileSync(path.join(outDir, "m1.css"), css.trim() + "\n");
fs.copyFileSync(path.join(root, "scripts", "m1-inner.css"), path.join(outDir, "inner.css"));
console.log("  wrote pages/m1.css, pages/inner.css");

/* ---- services index */
{
  const crumbs = [{ name: "Home", href: "/" }, { name: "Services", href: "/services" }];
  const bento = servicesSec.replace(/<h2 class="sec-h">[\s\S]*?<\/p>/, ""); // the page has its own heading
  const body = `${hero({
    crumbs,
    chip: "Services",
    title: "What we build for businesses.",
    lead: "From a first website to the software and automation that runs the business behind it. One partner, six capabilities.",
    actions: btn("/contact", "Tell us about your project") + btnS("/work", "Explore our work"),
  })}
${bento.replace('<section id="services" style="padding-top:0">', '<section id="services" style="padding-top:8px">')}
${stepperHtml}
${finalCta}`;
  write(
    "services.html",
    page({
      title: "Services",
      desc: "Website design and development, e-commerce, custom software, mobile apps, AI and business automation, and systems integration from one team.",
      path: "/services",
      current: "services",
      ld: [breadcrumbLd(crumbs)],
      body,
    }),
  );
}

/* ---- service detail */
for (const s of services) {
  const crumbs = [{ name: "Home", href: "/" }, { name: "Services", href: "/services" }, { name: s.name, href: `/services/${s.slug}` }];
  const related = projects.filter((p) => p.services.includes(s.slug));
  const lead = s.intro.map(esc).join("</p><p class=\"sub\" style=\"margin-top:14px\">");
  const first = related[0];
  const shot = first && fileOk(first.cover.url) ? shotFig(first.cover.url, first.cover.alt) : "";
  const spans = { 3: ["s4", "s4", "s4"], 4: ["s6", "s6", "s6", "s6"], 5: ["s7", "s5", "s4", "s4", "s4"], 6: ["s4", "s4", "s4", "s4", "s4", "s4"] }[s.deliverables.length] ?? s.deliverables.map(() => "s6");
  const deliver = `<div class="dg">${s.deliverables
    .map((d, i) => `<article class="bc dc ${spans[i]}"><div class="tx"><small>${String(i + 1).padStart(2, "0")}</small><h3>${esc(d.title)}</h3><p>${esc(d.description)}</p></div></article>`)
    .join("")}</div>`;
  const problems = s.problems.length
    ? section("problems", "Problems this solves", "The situations that usually bring people to this service.", `<ol class="prob">${s.problems.map((t, i) => `<li class="pc"><b>${String(i + 1).padStart(2, "0")}</b><p>${esc(t)}</p></li>`).join("")}</ol>`)
    : "";
  const relatedSvc = (s.relatedServices ?? []).map((slug) => svcBySlug.get(slug)).filter(Boolean);
  const body = `${hero({
    crumbs,
    chip: s.tier === "primary" ? "Core service" : "Capability",
    title: s.headline,
    lead: lead,
    actions: btn("/contact", "Tell us about your project") + (related.length ? btnS("#related-work", "See related work") : ""),
    shot,
  })}
${problems}
${section("included", "What is included", "The scope is agreed with you in planning. Not every project needs every item.", deliver)}
${s.technologies.length ? section("technology", "Built with", "Chosen to fit the problem, not the other way round.", techChips(s.technologies, `Technologies used for ${s.name}`)) : ""}
${stepperHtml}
${related.length ? section("related-work", "Related work", `Projects that show ${s.name.toLowerCase()} in practice.`, `<div class="wk">${related.map(projectCard).join("")}</div>`) : ""}
${s.faqs?.length ? section("faq", "Questions", "Straight answers to the usual ones.", faqHtml(s.faqs)) : ""}
${relatedSvc.length ? section("related-services", "Related services", "", `<div class="rs">${relatedSvc.map((r) => `<a class="rsc" href="/services/${r.slug}"><b>${esc(r.name)}${ARROW}</b><span>${esc(r.summary)}</span></a>`).join("")}</div>`) : ""}
${finalCta}`;
  write(
    `services/${s.slug}.html`,
    page({
      title: s.seo.title,
      desc: s.seo.description,
      path: `/services/${s.slug}`,
      current: "services",
      ld: [
        { "@context": "https://schema.org", "@type": "Service", name: s.name, description: s.seo.description, url: `${SITE}/services/${s.slug}`, provider: { "@type": "Organization", name: "NexxBuild", url: SITE } },
        breadcrumbLd(crumbs),
      ],
      body,
    }),
  );
}

/* ---- work index */
{
  const crumbs = [{ name: "Home", href: "/" }, { name: "Work", href: "/work" }];
  const body = `${hero({
    crumbs,
    chip: "Work",
    title: "Products we built, end to end.",
    lead: "A website with a quote engine, a mobile app, a workflow automation platform and an online store. Each page shows what was built, how, and which of our services it shows.",
    actions: btn("/contact", "Start a project"),
  })}
<section id="projects" style="padding-top:8px"><div class="wrap"><div class="wk">${projects.map(projectCard).join("")}</div></div></section>
${finalCta}`;
  write(
    "work.html",
    page({
      title: "Work",
      desc: "Real products NexxBuild designed and built: Afrimall, Photonnic, Qavero and Cadence Storefront.",
      path: "/work",
      current: "work",
      ld: [breadcrumbLd(crumbs)],
      body,
    }),
  );
}

/* ---- work detail */
for (const p of projects) {
  const crumbs = [{ name: "Home", href: "/" }, { name: "Work", href: "/work" }, { name: p.name, href: `/work/${p.slug}` }];
  const others = projects.filter((x) => x.slug !== p.slug);
  const shot = fileOk(p.cover.url) ? shotFig(p.cover.url, p.cover.alt) : "";
  const built = p.work.length
    ? section("built", "What we built", "", `<div class="dg">${p.work.map((w, i) => `<article class="bc dc ${p.work.length === 4 ? "s6" : "s4"}"><div class="tx"><small>${String(i + 1).padStart(2, "0")}</small><h3>${esc(w.title)}</h3><p>${esc(w.description)}</p></div></article>`).join("")}</div>`)
    : "";
  const context = p.context.length || p.solution.length
    ? `<section id="project"><div class="wrap split"><h2 class="sec-h l">The project</h2><div class="prose">${p.context.map((t) => `<p>${esc(t)}</p>`).join("")}${p.solution.length ? `<ul>${p.solution.map((t) => `<li>${esc(t)}</li>`).join("")}</ul>` : ""}</div></div></section>`
    : "";
  const shots = p.screenshots.filter((x) => fileOk(x.media.url));
  const gallery = shots.length
    ? section("screens", "Screens", "", `<div class="gal${shots.length === 1 ? " one" : ""}">${shots.map((x) => `<figure><img src="${x.media.url}" alt="${esc(x.media.alt)}" width="${x.media.width}" height="${x.media.height}" loading="lazy" decoding="async">${x.caption ? `<figcaption>${esc(x.caption)}</figcaption>` : ""}</figure>`).join("")}</div>`)
    : "";
  const svc = p.services.map((sl) => svcBySlug.get(sl)).filter(Boolean);
  const body = `${hero({
    crumbs,
    chip: p.category,
    title: p.name,
    lead: esc(p.summary),
    actions: btn("/contact", "Start a similar project") + btnS("/work", "All work"),
    shot,
  })}
${context}
${built}
${gallery}
${p.technologies.length ? section("technology", "Built with", "", techChips(p.technologies, `Technologies used for ${p.name}`)) : ""}
${svc.length ? section("services-shown", "Services this shows", "", `<div class="rs">${svc.map((r) => `<a class="rsc" href="/services/${r.slug}"><b>${esc(r.name)}${ARROW}</b><span>${esc(r.summary)}</span></a>`).join("")}</div>`) : ""}
${others.length ? section("more", "More work", "", `<div class="wk">${others.map(projectCard).join("")}</div>`) : ""}
${finalCta}`;
  write(
    `work/${p.slug}.html`,
    page({
      title: p.seo.title,
      desc: p.seo.description,
      path: `/work/${p.slug}`,
      current: "work",
      ld: [
        { "@context": "https://schema.org", "@type": "CreativeWork", name: p.name, description: p.seo.description, url: `${SITE}/work/${p.slug}`, image: SITE + p.cover.url, creator: { "@type": "Organization", name: "NexxBuild", url: SITE } },
        breadcrumbLd(crumbs),
      ],
      ogImage: p.cover.url.endsWith(".webp") ? "/og/og-image-1200x630.png" : p.cover.url,
      body,
    }),
  );
}

/* ---- contact */
{
  const crumbs = [{ name: "Home", href: "/" }, { name: "Start a project", href: "/contact" }];
  const needs = ["Website", "E-commerce", "Software", "Mobile app", "Automation", "Integration", "Not sure yet"];
  const steps = [
    ["You tell us what you need", "A few lines is enough: what it is, who it is for and what is not working today."],
    ["We reply with a plan", "What we would do, and what we still need to know before we can say more."],
    ["We agree the scope with you", "Scope is agreed in planning. Not every project needs every step."],
  ];
  const body = `<section class="ph ph-c"><div class="wrap ct">
<div class="ct-l">
${crumbsHtml(crumbs)}
<span class="chip"><i></i>Get in touch</span>
<h1>Tell us what you need to build.</h1>
<p class="sub">Describe it in your own words. We will reply with what we would do and what we still need to know.</p>
<ol class="next">${steps.map(([t, d], i) => `<li><b>${String(i + 1).padStart(2, "0")}</b><div><h3>${esc(t)}</h3><p>${esc(d)}</p></div></li>`).join("")}</ol>
</div>
<form class="ct-card" id="enq" novalidate aria-describedby="enq-note">
<h2>Your project</h2>
<div class="two">
<label class="f"><span>Name <em aria-hidden="true">*</em></span><input name="name" autocomplete="name" required maxlength="120" placeholder="Your name"><small class="err" data-for="name"></small></label>
<label class="f"><span>Work email <em aria-hidden="true">*</em></span><input name="email" type="email" autocomplete="email" required maxlength="200" placeholder="you@company.com"><small class="err" data-for="email"></small></label>
</div>
<label class="f"><span>Company <i>optional</i></span><input name="company" autocomplete="organization" maxlength="160" placeholder="Your company"></label>
<fieldset class="f needs"><legend>What do you need?</legend>${needs.map((n, i) => `<label class="opt"><input type="radio" name="need" value="${esc(n)}"${i === needs.length - 1 ? " checked" : ""}><span>${esc(n)}</span></label>`).join("")}</fieldset>
<label class="f"><span>About your project <em aria-hidden="true">*</em></span><textarea name="message" rows="6" required minlength="20" maxlength="4000" placeholder="What are you building, who is it for, and what is not working today?"></textarea><small class="err" data-for="message"></small></label>
<div class="hp" aria-hidden="true"><label>Website<input name="website" tabindex="-1" autocomplete="off"></label></div>
<div class="send"><button type="submit" class="btn btn-a">${BTN_ICON}Send enquiry</button><p id="enq-note">We use what you send only to reply to your enquiry.</p></div>
<p class="status" role="status" aria-live="polite" hidden></p>
</form>
<div class="ct-ok" id="enq-ok" hidden role="status"><div class="tick" aria-hidden="true"><svg viewBox="0 0 24 24" width="28" height="28" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12.5l4.5 4.5L19 7.5"/></svg></div><h2>Thank you<span id="enq-name"></span>.</h2><p>We have your enquiry and will reply to <b id="enq-mail"></b>.</p><a class="btn btn-s" href="/work">Explore our work${ARROW_SM}</a></div>
</div></section>`;
  const js = `(function(){var f=document.getElementById('enq');if(!f)return;var ok=document.getElementById('enq-ok'),st=f.querySelector('.status');
function err(n,m){var e=f.querySelector('[data-for="'+n+'"]');if(e){e.textContent=m||''}var i=f.elements[n];if(i){i.setAttribute('aria-invalid',m?'true':'false')}}
f.addEventListener('submit',function(e){e.preventDefault();var d=new FormData(f),v={name:String(d.get('name')||'').trim(),email:String(d.get('email')||'').trim(),message:String(d.get('message')||'').trim()},bad=false;
err('name');err('email');err('message');st.hidden=true;
if(!v.name){err('name','Enter your name.');bad=true}
if(!/^\\S+@\\S+\\.\\S+$/.test(v.email)){err('email','Enter a valid email address.');bad=true}
if(v.message.length<20){err('message','Tell us a little more (at least 20 characters).');bad=true}
if(bad){var first=f.querySelector('[aria-invalid="true"]');first&&first.focus();return}
var b=f.querySelector('button[type=submit]');b.disabled=true;b.setAttribute('aria-busy','true');
fetch('/api/enquiry',{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify({name:v.name,email:v.email,company:String(d.get('company')||'').trim(),need:String(d.get('need')||''),message:v.message,website:String(d.get('website')||'')})})
.then(function(r){return r.json().catch(function(){return{}}).then(function(j){return{ok:r.ok&&j.ok,j:j}})})
.then(function(x){if(x.ok){f.hidden=true;document.getElementById('enq-name').textContent=v.name?', '+v.name.split(' ')[0]:'';document.getElementById('enq-mail').textContent=v.email;ok.hidden=false;ok.scrollIntoView({block:'center'});}else{throw 0}})
.catch(function(){st.textContent='We could not send that just now. Please try again in a moment.';st.hidden=false;b.disabled=false;b.removeAttribute('aria-busy')})})})();`;
  write(
    "contact.html",
    page({
      title: "Start a project",
      desc: "Tell NexxBuild what you need to build. We reply with what we would do and what we still need to know.",
      path: "/contact",
      current: "contact",
      robots: "noindex,follow",
      ld: [breadcrumbLd(crumbs)],
      body,
      extraJs: js,
    }),
  );
}

console.log("done");
