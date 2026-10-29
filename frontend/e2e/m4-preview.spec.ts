import AxeBuilder from "@axe-core/playwright";
import { expect, test, type Page } from "@playwright/test";

/**
 * M4 in PREVIEW mode (APP_ENV=staging, CONTENT_PREVIEW=true): the four projects are visible so the
 * owner can review them, clearly marked "Preview only" and not indexable. Run with E2E_MODE=preview.
 */
test.skip(process.env.E2E_MODE !== "preview", "preview-mode checks");

const THEME_KEY = "nexxbuild-theme";
const WIDTHS = [360, 390, 430, 768, 1024, 1440] as const;
const PAGES = [
  "/services",
  "/services/website-design-development",
  "/services/api-systems-integration",
  "/work",
  "/work/afrimall",
  "/work/photonnic",
  "/work/qavero",
  "/work/cadence-storefront",
] as const;

async function overflow(page: Page) {
  return page.evaluate(
    () => document.documentElement.scrollWidth - document.documentElement.clientWidth,
  );
}

/** Lazy images only load when scrolled to; walk the page so every one is requested. */
async function loadEverything(page: Page) {
  // Lazy images load as they near the viewport. Make them eager so every file is requested, then
  // wait for all of them: this checks the files exist and decode, not the browser's lazy heuristics.
  await page.evaluate(() => {
    document.querySelectorAll<HTMLImageElement>("img[loading='lazy']").forEach((i) => {
      i.loading = "eager";
    });
  });
  await page.waitForFunction(() => [...document.images].every((i) => i.complete), null, {
    timeout: 20_000,
  });
}

test.describe("portfolio in preview", () => {
  test("lists the four approved projects, each linking to its page, marked preview-only", async ({
    page,
  }) => {
    await page.goto("/work");
    await expect(page.getByText("Preview only")).toBeVisible();
    for (const slug of ["afrimall", "photonnic", "qavero", "cadence-storefront"]) {
      await expect(page.locator(`main a[href="/work/${slug}"]`)).toHaveCount(1);
    }
    const names = await page.locator("main article h3").allTextContents();
    expect(names.map((n) => n.trim()).sort()).toEqual(
      ["Afrimall", "Cadence Storefront", "Photonnic", "Qavero"].sort(),
    );
    // Never Bizma, never the Cadence admin.
    await expect(page.locator("body")).not.toContainText(/bizma/i);
    await expect(page.locator("body")).not.toContainText(/cadence admin/i);
  });

  test("preview pages are never indexable and the sitemap is empty outside production", async ({
    page,
    request,
  }) => {
    await page.goto("/work/qavero");
    await expect(page.locator('meta[name="robots"]')).toHaveAttribute("content", /noindex/);
    const xml = await (await request.get("/sitemap.xml")).text();
    expect(xml).not.toContain("<loc>");
    const robots = await (await request.get("/robots.txt")).text();
    expect(robots).toMatch(/Disallow: \//);
  });

  for (const slug of ["afrimall", "photonnic", "qavero", "cadence-storefront"]) {
    test(`project page ${slug}: heading, breadcrumb, images, links and metadata`, async ({
      page,
    }) => {
      const response = await page.goto(`/work/${slug}`);
      expect(response?.status()).toBe(200);
      await expect(page.getByRole("heading", { level: 1 })).toHaveCount(1);
      await expect(page.getByRole("navigation", { name: "Breadcrumb" })).toContainText("Work");
      await expect(page.getByText("Preview only")).toBeVisible();
      await loadEverything(page);
      // Every image has alt text and really loaded: no broken-image icons.
      const images = await page.locator("main img").evaluateAll((els) =>
        (els as HTMLImageElement[]).map((i) => ({
          alt: i.getAttribute("alt"),
          ok: i.naturalWidth > 0,
          src: i.getAttribute("src"),
        })),
      );
      expect(images.length).toBeGreaterThan(0);
      for (const img of images) {
        expect(img.alt, `alt for ${img.src}`).not.toBeNull();
        expect(img.ok, `loaded ${img.src}`).toBe(true);
      }
      await expect(page.locator('link[rel="canonical"]')).toHaveAttribute(
        "href",
        new RegExp(`/work/${slug}$`),
      );
      const blocks = (
        await page
          .locator('script[type="application/ld+json"]')
          .evaluateAll((els) => els.map((e) => JSON.parse(e.textContent ?? "{}")))
      ).flat();
      expect(blocks.map((b) => b["@type"]).sort()).toEqual(["BreadcrumbList", "CreativeWork"]);
      const work = blocks.find((b) => b["@type"] === "CreativeWork");
      for (const k of ["author", "creator", "datePublished", "aggregateRating", "review"]) {
        expect(work).not.toHaveProperty(k);
      }
      // No invented results section: outcomes are empty, so the section must not exist.
      await expect(page.getByRole("heading", { name: "Results" })).toHaveCount(0);
      // No external link was approved for any project.
      await expect(page.getByRole("link", { name: /Visit the live site/ })).toHaveCount(0);
    });
  }

  test("project to service relationships are accurate in both directions", async ({ page }) => {
    await page.goto("/work/qavero");
    const delivered = await page
      .locator("#overview a[href^='/services/']")
      .evaluateAll((els) => els.map((e) => e.getAttribute("href")));
    expect(delivered).toEqual([
      "/services/custom-software-web-applications",
      "/services/ai-business-automation",
    ]);

    await page.goto("/services/mobile-app-development");
    await expect(page.locator("#related-work a[href='/work/photonnic']")).toHaveCount(1);
    await expect(page.locator("#related-work a[href^='/work/']")).toHaveCount(1);

    // Nothing evidences API integration, so no project may be attached to it.
    await page.goto("/services/api-systems-integration");
    await expect(page.locator("#related-work")).toHaveCount(0);
    await expect(page.getByText("Preview only")).toHaveCount(0);
  });

  test("related projects share a delivered service; a project with none shows none", async ({
    page,
  }) => {
    await page.goto("/work/afrimall");
    await expect(page.locator("#related a[href='/work/qavero']")).toHaveCount(1);
    await expect(page.locator("#related a[href^='/work/']")).toHaveCount(1);
    await page.goto("/work/photonnic");
    await expect(page.locator("#related")).toHaveCount(0);
  });

  test("the cover image is not repeated as the first screenshot", async ({ page }) => {
    await page.goto("/work/qavero");
    const srcs = await page
      .locator("main img")
      .evaluateAll((els) =>
        (els as HTMLImageElement[])
          .map((i) => i.getAttribute("src"))
          .filter((s) => s?.startsWith("/work/")),
      );
    const canvas = srcs.filter((s) => s === "/work/qavero-canvas.webp");
    expect(canvas).toHaveLength(1);
    // Afrimall has only its cover, so there is no Screens section at all.
    await page.goto("/work/afrimall");
    await expect(page.getByRole("heading", { name: "Screens" })).toHaveCount(0);
  });

  test("a very long project title is handled by the card without overflow", async ({ page }) => {
    await page.setViewportSize({ width: 360, height: 800 });
    await page.goto("/work");
    await page.evaluate(() => {
      const h = document.querySelector("main article h3 a");
      if (h) h.firstChild!.textContent = "Internationalisation".repeat(6);
    });
    expect(await overflow(page)).toBe(0);
  });
});

test.describe("services in preview", () => {
  test("overview lists related work and marks it preview-only", async ({ page }) => {
    await page.goto("/services");
    await expect(
      page.getByRole("heading", { level: 2, name: /Work behind these services/ }),
    ).toBeVisible();
    await expect(page.getByText("Preview only")).toBeVisible();
    await expect(page.locator("#work a[href^='/work/']")).toHaveCount(4);
  });

  test("the FAQ opens with the keyboard", async ({ page }) => {
    await page.goto("/services/ecommerce-development");
    const first = page.locator("#faq summary").first();
    await first.focus();
    await page.keyboard.press("Enter");
    await expect(page.locator("#faq details").first()).toHaveAttribute("open", "");
    await page.keyboard.press("Space");
    await expect(page.locator("#faq details").first()).not.toHaveAttribute("open", "");
  });

  test("the engagement steps are a real ordered list of seven", async ({ page }) => {
    await page.goto("/services/custom-software-web-applications");
    await expect(page.locator("#process ol > li")).toHaveCount(7);
  });
});

test.describe("navigation and history", () => {
  test("card, breadcrumb, back and forward all behave", async ({ page }) => {
    await page.goto("/services");
    await page.locator('main a[href="/services/ecommerce-development"]').first().click();
    await expect(page).toHaveURL(/\/services\/ecommerce-development$/);
    await expect(page.getByRole("heading", { level: 1 })).toContainText("Online stores");
    await page.goBack();
    await expect(page).toHaveURL(/\/services$/);
    await page.goForward();
    await expect(page).toHaveURL(/\/services\/ecommerce-development$/);
    await page
      .getByRole("navigation", { name: "Breadcrumb" })
      .getByRole("link", { name: "Services" })
      .click();
    await expect(page).toHaveURL(/\/services$/);
  });

  test("the header marks the current section and links to real routes", async ({ page }) => {
    await page.setViewportSize({ width: 1440, height: 900 });
    await page.goto("/work/qavero");
    const nav = page.getByRole("navigation", { name: "Primary" });
    await expect(nav.getByRole("link", { name: "Work" })).toHaveAttribute("aria-current", "page");
    await expect(nav.getByRole("link", { name: "Services" })).not.toHaveAttribute(
      "aria-current",
      "page",
    );
    await nav.getByRole("link", { name: "Services" }).click();
    await expect(page).toHaveURL(/\/services$/);
  });

  test("every contact CTA leads to the existing enquiry page", async ({ page }) => {
    for (const path of [
      "/services",
      "/services/mobile-app-development",
      "/work",
      "/work/photonnic",
    ]) {
      await page.goto(path);
      const ctas = await page.locator('main a[href="/contact"]').count();
      expect(ctas, path).toBeGreaterThan(0);
    }
    await page.goto("/services");
    await page.locator('main a[href="/contact"]').first().click();
    await expect(page).toHaveURL(/\/contact$/);
  });

  test("the phone menu offers the new pages and closes with Escape", async ({ page }) => {
    await page.setViewportSize({ width: 390, height: 844 });
    await page.goto("/services");
    await page.getByRole("button", { name: "Open menu" }).click();
    const menu = page.locator("#site-menu");
    for (const href of ["/services", "/work", "/contact"]) {
      await expect(menu.locator(`a[href="${href}"]`).first()).toBeVisible();
    }
    await page.keyboard.press("Escape");
    await expect(menu).toBeHidden();
  });
});

test.describe("theme on the new pages", () => {
  test("dark by default, light persists while navigating", async ({ browser }) => {
    const context = await browser.newContext({ colorScheme: "light" });
    const page = await context.newPage();
    await page.goto("/services");
    await expect(page.locator("html")).toHaveAttribute("data-theme", "dark");
    await page.getByRole("button", { name: "Switch to light theme" }).click();
    await expect(page.locator("html")).toHaveAttribute("data-theme", "light");
    await page.locator('main a[href="/services/mobile-app-development"]').first().click();
    await expect(page).toHaveURL(/mobile-app-development$/);
    await expect(page.locator("html")).toHaveAttribute("data-theme", "light");
    expect(await page.evaluate((k) => localStorage.getItem(k), THEME_KEY)).toBe("light");
    await context.close();
  });
});

test.describe("reduced motion", () => {
  test("card hover motion collapses under prefers-reduced-motion", async ({ browser }) => {
    const context = await browser.newContext({ reducedMotion: "reduce" });
    const page = await context.newPage();
    await page.goto("/work");
    const durations = await page
      .locator("main article")
      .first()
      .evaluate((el) => ({
        card: getComputedStyle(el).transitionDuration,
        img: getComputedStyle(el.querySelector("img")!).transitionDuration,
      }));
    // The global reduced-motion rule sets durations to 0.01ms rather than exactly 0.
    expect(parseFloat(durations.card)).toBeLessThan(0.001);
    expect(parseFloat(durations.img)).toBeLessThan(0.001);
    await context.close();
  });
});

for (const theme of ["dark", "light"] as const) {
  test.describe(`${theme} theme quality`, () => {
    test.beforeEach(async ({ page }) => {
      await page.addInitScript(
        ([k, t]) => {
          try {
            localStorage.setItem(k as string, t as string);
          } catch {}
        },
        [THEME_KEY, theme],
      );
    });

    for (const path of PAGES) {
      test(`no horizontal overflow at any width: ${path}`, async ({ page }) => {
        await page.goto(path);
        for (const width of WIDTHS) {
          await page.setViewportSize({ width, height: 900 });
          await page.waitForTimeout(50);
          expect(await overflow(page), `${path} at ${width}px`).toBe(0);
        }
      });

      test(`axe finds no violations: ${path}`, async ({ page }) => {
        await page.goto(path);
        await loadEverything(page);
        // The decorative footer watermark is aria-hidden pure decoration (WCAG 1.4.3 exempts it).
        const results = await new AxeBuilder({ page })
          .withTags(["wcag2a", "wcag2aa", "wcag21a", "wcag21aa", "wcag22aa"])
          .exclude("[data-decorative]")
          .analyze();
        expect(
          results.violations.map(
            (v) => `${v.id}: ${v.nodes.map((n) => n.target.join(" ")).join(" | ")}`,
          ),
        ).toEqual([]);
      });
    }
  });
}

test.describe("keyboard", () => {
  test("every focus stop on a project page is on top and on screen when focused", async ({
    page,
  }) => {
    await page.setViewportSize({ width: 1440, height: 900 });
    await page.goto("/work/qavero");
    const covered: string[] = [];
    for (let i = 0; i < 45; i++) {
      await page.keyboard.press("Tab");
      // html scrolls smoothly, so let focus-driven scrolling settle before measuring.
      await page.evaluate(
        () =>
          new Promise<void>((resolve) => {
            let last = -1;
            let stable = 0;
            const tick = () => {
              stable = window.scrollY === last ? stable + 1 : 0;
              last = window.scrollY;
              if (stable >= 4) resolve();
              else requestAnimationFrame(tick);
            };
            tick();
          }),
      );
      const result = await page.evaluate(() => {
        const el = document.activeElement as HTMLElement | null;
        if (!el || el === document.body) return null;
        const r = el.getBoundingClientRect();
        if (r.width === 0 || r.height === 0) return null;
        const x = Math.min(Math.max(r.left + r.width / 2, 0), innerWidth - 1);
        const y = Math.min(Math.max(r.top + r.height / 2, 0), innerHeight - 1);
        const top = document.elementFromPoint(x, y);
        const label =
          el.getAttribute("aria-label") || el.textContent?.trim().slice(0, 30) || el.tagName;
        return {
          label,
          ok:
            r.bottom > 0 &&
            r.top < innerHeight &&
            !!top &&
            (el === top || el.contains(top) || top.contains(el)),
        };
      });
      if (result && !result.ok) covered.push(result.label);
    }
    expect(covered).toEqual([]);
  });

  test("card links show a visible focus ring", async ({ page }) => {
    await page.goto("/work");
    const link = page.locator("main article h3 a").first();
    await link.focus();
    const outline = await link.evaluate((el) => {
      const s = getComputedStyle(el);
      return { style: s.outlineStyle, width: parseFloat(s.outlineWidth) };
    });
    expect(outline.style).not.toBe("none");
    expect(outline.width).toBeGreaterThan(0);
  });
});
