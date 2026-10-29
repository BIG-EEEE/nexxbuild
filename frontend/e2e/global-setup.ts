import type { FullConfig } from "@playwright/test";

/**
 * Warms the freshly built server before the first test. Right after `next build` the first request
 * for each page and each script bundle can take tens of seconds on a Windows machine (new files are
 * scanned and cold-read), and the first tests of a run then hit the 30 second limit even though they
 * pass once everything is warm. This visits the key pages and fetches the scripts, styles and fonts
 * they reference, with a generous limit of its own, so no test limit has to be loosened. It asserts
 * nothing: a page that is really broken still fails in its own test.
 */
const PAGES = [
  "/",
  "/services",
  "/services/ecommerce-development",
  "/services/website-design-development",
  "/work",
  "/work/afrimall",
  "/work/qavero",
  "/contact",
  "/sitemap.xml",
  "/robots.txt",
];

const ASSET = /\/_next\/static\/[^"'\s)\\]+/g;

async function get(url: string) {
  try {
    const response = await fetch(url, { signal: AbortSignal.timeout(90_000) });
    return response.ok ? await response.text() : "";
  } catch {
    return "";
  }
}

export default async function globalSetup(config: FullConfig) {
  const base = config.projects[0]?.use.baseURL;
  if (!base) return;

  const assets = new Set<string>();
  for (const path of PAGES) {
    const body = await get(base + path);
    for (const match of body.matchAll(ASSET)) assets.add(match[0]);
  }
  // Scripts, styles and fonts, a few at a time.
  const queue = [...assets].slice(0, 120);
  await Promise.all(
    Array.from({ length: 6 }, async () => {
      for (let url = queue.shift(); url; url = queue.shift()) await get(base + url);
    }),
  );
}
