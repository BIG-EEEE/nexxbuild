/**
 * Shell tests. "/" is now the approved M1 mockup served verbatim from /m1 (next.config.ts rewrite), so
 * the React shell (header, menu, theme, footer, motion, metadata helpers) is exercised through
 * /services, which renders inside the same layout. The mockup itself is covered by e2e/m4-production.spec.ts.
 */
import AxeBuilder from "@axe-core/playwright";
import { expect, test, type Page } from "@playwright/test";

const WIDTHS = [320, 375, 768, 1024, 1440] as const;
const THEME_KEY = "nx-theme";

async function noHorizontalOverflow(page: Page) {
  return page.evaluate(
    () => document.documentElement.scrollWidth - document.documentElement.clientWidth,
  );
}

test.describe("theme", () => {
  test("first-time visitors get dark, even when the system prefers light", async ({ browser }) => {
    const context = await browser.newContext({ colorScheme: "light" });
    const page = await context.newPage();
    await page.goto("/services");
    await expect(page.locator("html")).toHaveAttribute("data-theme", "dark");
    await context.close();
  });

  test("light choice persists across reload with no dark flash", async ({ page }) => {
    await page.goto("/services");
    await page.getByRole("button", { name: /^(switch to )?light theme$/i }).locator("visible=true").click();
    await expect(page.locator("html")).toHaveAttribute("data-theme", "light");
    expect(await page.evaluate((k) => localStorage.getItem(k), THEME_KEY)).toBe("light");

    // The init script must apply the theme before the first paint: record it at DOMContentLoaded.
    await page.addInitScript(() => {
      document.addEventListener("DOMContentLoaded", () => {
        (window as unknown as { __themeAtDcl: string }).__themeAtDcl =
          document.documentElement.dataset.theme ?? "";
      });
    });
    await page.reload();
    await expect(page.locator("html")).toHaveAttribute("data-theme", "light");
    expect(
      await page.evaluate(() => (window as unknown as { __themeAtDcl: string }).__themeAtDcl),
    ).toBe("light");
    const bg = await page.evaluate(() => getComputedStyle(document.body).backgroundColor);
    expect(bg).toBe("rgb(255, 255, 255)");
  });

  test("works when storage is blocked", async ({ page }) => {
    await page.addInitScript(() => {
      Object.defineProperty(window, "localStorage", {
        get() {
          throw new Error("blocked");
        },
      });
    });
    await page.goto("/services");
    await expect(page.locator("html")).toHaveAttribute("data-theme", "dark");
    await page.getByRole("button", { name: /^(switch to )?light theme$/i }).locator("visible=true").click();
    await expect(page.locator("html")).toHaveAttribute("data-theme", "light");
  });
});

for (const theme of ["dark", "light"] as const) {
  test.describe(`${theme} theme layout`, () => {
    for (const width of WIDTHS) {
      test(`no horizontal overflow at ${width}px on /services, /contact and a 404`, async ({ page }) => {
        await page.setViewportSize({ width, height: 900 });
        await page.addInitScript(([k, t]) => localStorage.setItem(k!, t!), [THEME_KEY, theme]);
        for (const path of ["/services", "/contact", "/does-not-exist"]) {
          await page.goto(path);
          await expect(page.locator("html")).toHaveAttribute("data-theme", theme);
          expect(await noHorizontalOverflow(page), `${path} @${width}`).toBeLessThanOrEqual(0);
        }
      });
    }

    test("passes axe (WCAG 2.2 AA tags)", async ({ page }) => {
      test.setTimeout(90_000);
      await page.addInitScript(([k, t]) => localStorage.setItem(k!, t!), [THEME_KEY, theme]);
      for (const path of ["/services", "/contact"]) {
        await page.goto(path);
        await page.waitForLoadState("networkidle");
        const results = await new AxeBuilder({ page })
          .exclude("[data-decorative]")
          .withTags(["wcag2a", "wcag2aa", "wcag21a", "wcag21aa", "wcag22aa"])
          .analyze();
        expect(
          results.violations.map(
            (v) => `${v.id}: ${v.nodes.map((n) => n.target.join(" ")).join(" | ")}`,
          ),
        ).toEqual([]);
      }
    });
  });
}

test.describe("navigation", () => {
  test("skip link moves focus to main", async ({ page }) => {
    await page.goto("/services");
    await page.keyboard.press("Tab");
    const skip = page.getByRole("link", { name: "Skip to main content" });
    await expect(skip).toBeFocused();
    await page.keyboard.press("Enter");
    await expect(page.locator("#main")).toBeFocused();
  });

  test("menu opens, traps focus, closes with Escape and returns focus", async ({ page }) => {
    await page.setViewportSize({ width: 390, height: 800 });
    await page.goto("/services");
    const burger = page.getByRole("button", { name: "Open menu" });
    await burger.click();
    const dialog = page.getByRole("dialog", { name: "Site menu" });
    await expect(dialog).toBeVisible();
    await expect(page.getByRole("button", { name: "Close menu" })).toHaveAttribute(
      "aria-expanded",
      "true",
    );
    expect(await page.evaluate(() => document.body.style.overflow)).toBe("hidden");
    await expect(dialog.getByRole("link").first()).toBeFocused();

    await page.keyboard.press("Escape");
    await expect(dialog).toBeHidden();
    await expect(page.getByRole("button", { name: "Open menu" })).toBeFocused();
    expect(await page.evaluate(() => document.body.style.overflow)).toBe("");
  });

  test("menu links are not reachable by keyboard while closed", async ({ page }) => {
    await page.setViewportSize({ width: 390, height: 800 });
    await page.goto("/services");
    const reachable = await page.evaluate(() => {
      const dialog = document.getElementById("site-menu")!;
      return dialog.hasAttribute("inert") && getComputedStyle(dialog).visibility === "hidden";
    });
    expect(reachable).toBe(true);
  });

  test("every keyboard stop is on top and on screen when focused (M1 'covered focus' regression)", async ({
    page,
  }) => {
    await page.setViewportSize({ width: 1440, height: 900 });
    await page.goto("/services");
    const covered: string[] = [];
    for (let i = 0; i < 40; i++) {
      await page.keyboard.press("Tab");
      // html has scroll-behavior:smooth, so wait for focus-driven scrolling to finish before measuring.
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
        const onScreen = r.bottom > 0 && r.top < innerHeight;
        const label =
          el.getAttribute("aria-label") || el.textContent?.trim().slice(0, 30) || el.tagName;
        return {
          label,
          ok: onScreen && !!top && (el === top || el.contains(top) || top.contains(el)),
        };
      });
      if (result && !result.ok) covered.push(result.label);
    }
    expect(covered).toEqual([]);
  });
});

test.describe("motion", () => {
  test("pause control stops the announcement marquee", async ({ page }) => {
    await page.goto("/services");
    const track = page.locator(".nx-ambient").first();
    await expect(track).toHaveCSS("animation-play-state", "running");
    await page.getByRole("button", { name: "Pause animations" }).click();
    await expect(page.locator("html")).toHaveAttribute("data-motion", "paused");
    await expect(track).toHaveCSS("animation-play-state", "paused");
  });

  test("reduced motion removes loops and reveal hiding", async ({ browser }) => {
    const context = await browser.newContext({ reducedMotion: "reduce" });
    const page = await context.newPage();
    await page.goto("/services");
    await expect(page.locator(".nx-ambient").first()).toHaveCSS("animation-name", "none");
    // Everything is visible without scrolling through it.
    const hidden = await page.evaluate(
      () =>
        [...document.querySelectorAll(".nx-reveal")].filter(
          (el) => getComputedStyle(el).opacity !== "1",
        ).length,
    );
    expect(hidden).toBe(0);
    await context.close();
  });

  test("content is visible with JavaScript disabled", async ({ browser }) => {
    const context = await browser.newContext({ javaScriptEnabled: false });
    const page = await context.newPage();
    await page.goto("/services");
    await expect(page.getByRole("heading", { level: 1 })).toBeVisible();
    await expect(page.getByRole("heading", { level: 2, name: "Things we build" })).toBeVisible();
    await expect(
      page.getByRole("heading", { name: "Website design and development" }),
    ).toBeVisible();
    await context.close();
  });
});

test.describe("seo (production build)", () => {
  test("services metadata, canonical, robots and structured data", async ({ page }) => {
    await page.goto("/services");
    await expect(page).toHaveTitle("Services | NexxBuild");
    const canonical = await page.locator('link[rel="canonical"]').getAttribute("href");
    expect(canonical).toBe("http://127.0.0.1:3100/services");
    await expect(page.locator('meta[name="robots"]')).toHaveAttribute("content", "index, follow");
    await expect(page.locator('meta[property="og:image"]')).toHaveAttribute(
      "content",
      //og/og-image-1200x630.png$/,
    );
    await expect(page.locator('meta[name="twitter:card"]')).toHaveAttribute(
      "content",
      "summary_large_image",
    );

    const blocks = await page.locator('script[type="application/ld+json"]').allTextContents();
    const parsed = blocks.flatMap((b) => [JSON.parse(b)].flat());
    expect(parsed.map((p) => p["@type"])).toEqual(["BreadcrumbList"]);
    expect(JSON.stringify(parsed)).not.toMatch(/address|telephone|aggregateRating|review/i);
  });

  test("exactly one h1 and no skipped heading levels", async ({ page }) => {
    await page.goto("/services");
    const levels = await page.evaluate(() =>
      [...document.querySelectorAll("h1,h2,h3,h4,h5,h6")].map((h) => Number(h.tagName[1])),
    );
    expect(levels.filter((l) => l === 1)).toHaveLength(1);
    for (let i = 1; i < levels.length; i++)
      expect(levels[i]! - levels[i - 1]!).toBeLessThanOrEqual(1);
  });

  test("contact page is noindex and canonical to itself", async ({ page }) => {
    await page.goto("/contact");
    await expect(page.locator('meta[name="robots"]')).toHaveAttribute(
      "content",
      "noindex, nofollow",
    );
    expect(await page.locator('link[rel="canonical"]').getAttribute("href")).toBe(
      "http://127.0.0.1:3100/contact",
    );
  });

  test("robots.txt and sitemap.xml list only real, indexable routes", async ({ request }) => {
    const robots = await (await request.get("/robots.txt")).text();
    expect(robots).toContain("Allow: /");
    expect(robots).toContain("Disallow: /api/");
    expect(robots).toContain("Sitemap: http://127.0.0.1:3100/sitemap.xml");

    const sitemap = await (await request.get("/sitemap.xml")).text();
    const locs = [...sitemap.matchAll(/<loc>([^<]+)<\/loc>/g)].map((m) => m[1]);
    expect(locs).toEqual([
      "http://127.0.0.1:3100",
      "http://127.0.0.1:3100/services",
      "http://127.0.0.1:3100/work",
      "http://127.0.0.1:3100/services/website-design-development",
      "http://127.0.0.1:3100/services/ecommerce-development",
      "http://127.0.0.1:3100/services/custom-software-web-applications",
      "http://127.0.0.1:3100/services/mobile-app-development",
      "http://127.0.0.1:3100/services/ai-business-automation",
      "http://127.0.0.1:3100/services/api-systems-integration",
      "http://127.0.0.1:3100/work/afrimall",
      "http://127.0.0.1:3100/work/photonnic",
      "http://127.0.0.1:3100/work/qavero",
      "http://127.0.0.1:3100/work/cadence-storefront",
    ]);
  });

  test("unknown routes return 404 with a recovery link", async ({ page }) => {
    const response = await page.goto("/nope");
    expect(response?.status()).toBe(404);
    await expect(page.getByRole("link", { name: "Go to the homepage" })).toBeVisible();
  });

  test("health endpoint is live and revalidate is closed without a secret", async ({ request }) => {
    expect((await request.get("/api/health")).status()).toBe(200);
    expect((await request.post("/api/revalidate", { data: {} })).status()).toBe(503);
  });
});

test.describe("security", () => {
  test("no server-only configuration reaches the client bundle", async ({ page }) => {
    const bodies: string[] = [];
    page.on("response", async (r) => {
      if (r.url().includes("/_next/static/") && r.url().endsWith(".js"))
        bodies.push(await r.text().catch(() => ""));
    });
    await page.goto("/services");
    await page.waitForLoadState("networkidle");
    const all = bodies.join("\n");
    expect(all).not.toMatch(/REVALIDATE_SECRET|API_BASE_URL/);
  });

  test("security headers are set and the framework banner is hidden", async ({ request }) => {
    const res = await request.get("/");
    const h = res.headers();
    expect(h["x-content-type-options"]).toBe("nosniff");
    expect(h["referrer-policy"]).toBe("strict-origin-when-cross-origin");
    expect(h["x-powered-by"]).toBeUndefined();
  });
});
