import { expect, test } from "@playwright/test";

/**
 * M4 in PRODUCTION mode (APP_ENV=production, CONTENT_PREVIEW=false). Services are public. All four
 * projects are "review" (client permission and attribution not recorded), so no project page,
 * link, card, screenshot or sitemap entry may exist. Run with E2E_MODE=production (the default).
 */
test.skip(process.env.E2E_MODE === "preview", "production-mode checks");

const SERVICES = [
  "website-design-development",
  "ecommerce-development",
  "custom-software-web-applications",
  "mobile-app-development",
  "ai-business-automation",
  "api-systems-integration",
] as const;
const PROJECTS = ["afrimall", "photonnic", "qavero", "cadence-storefront"] as const;

test.describe("services in production", () => {
  test("overview lists the six services, each linking to its own page", async ({ page }) => {
    const response = await page.goto("/services");
    expect(response?.status()).toBe(200);
    await expect(page.getByRole("heading", { level: 1 })).toHaveText(/What we build/);
    for (const slug of SERVICES) {
      await expect(page.locator(`main a[href="/services/${slug}"]`).first()).toBeVisible();
    }
    // Two groups, primary then supporting.
    await expect(page.getByRole("heading", { level: 2, name: "Things we build" })).toBeVisible();
    await expect(page.getByRole("heading", { level: 2, name: /Capabilities/ })).toBeVisible();
  });

  test("overview exposes no project: no work section, no project images, no preview notice", async ({
    page,
  }) => {
    await page.goto("/services");
    await expect(page.getByRole("heading", { name: /Work behind these services/ })).toHaveCount(0);
    await expect(page.locator('main img[src^="/work/"]')).toHaveCount(0);
    await expect(page.locator('main a[href^="/work/"]')).toHaveCount(0);
    await expect(page.getByText("Preview only")).toHaveCount(0);
  });

  for (const slug of SERVICES) {
    test(`service page ${slug} renders with unique metadata and no project links`, async ({
      page,
    }) => {
      const response = await page.goto(`/services/${slug}`);
      expect(response?.status()).toBe(200);
      await expect(page.getByRole("heading", { level: 1 })).toHaveCount(1);
      await expect(page.getByRole("navigation", { name: "Breadcrumb" })).toContainText("Services");
      expect(await page.locator("title").textContent()).toMatch(/\| NexxBuild$/);
      await expect(page.locator('link[rel="canonical"]')).toHaveAttribute(
        "href",
        new RegExp(`/services/${slug}$`),
      );
      await expect(page.locator('meta[name="robots"]')).toHaveAttribute(
        "content",
        /^index, follow/,
      );
      await expect(page.locator('main a[href^="/work/"]')).toHaveCount(0);
      // The enquiry entry point is the existing /contact page.
      await expect(page.locator('main a[href="/contact"]').first()).toBeVisible();
    });
  }

  test("service titles and descriptions are all different", async ({ page }) => {
    const titles = new Set<string>();
    const descriptions = new Set<string>();
    for (const slug of SERVICES) {
      await page.goto(`/services/${slug}`);
      titles.add((await page.locator("title").textContent()) ?? "");
      descriptions.add(
        (await page.locator('meta[name="description"]').getAttribute("content")) ?? "",
      );
    }
    expect(titles.size).toBe(SERVICES.length);
    expect(descriptions.size).toBe(SERVICES.length);
  });

  test("a service nobody has evidenced shows no related work section, only real relations", async ({
    page,
  }) => {
    await page.goto("/services/api-systems-integration");
    await expect(page.getByRole("heading", { name: "Related work" })).toHaveCount(0);
    await expect(page.getByRole("heading", { name: "Related services" })).toBeVisible();
  });

  test("service JSON-LD is a Service plus a BreadcrumbList and states no invented facts", async ({
    page,
  }) => {
    await page.goto("/services/mobile-app-development");
    const blocks = (
      await page
        .locator('script[type="application/ld+json"]')
        .evaluateAll((els) => els.map((e) => JSON.parse(e.textContent ?? "{}")))
    ).flat();
    const types = blocks.map((b) => b["@type"]).sort();
    expect(types).toEqual(["BreadcrumbList", "Service"]);
    const service = blocks.find((b) => b["@type"] === "Service");
    for (const forbidden of ["offers", "aggregateRating", "review", "areaServed", "priceRange"]) {
      expect(service).not.toHaveProperty(forbidden);
    }
    const crumbs = blocks.find((b) => b["@type"] === "BreadcrumbList");
    expect(crumbs.itemListElement.map((i: { name: string }) => i.name)).toEqual([
      "Home",
      "Services",
      "Mobile applications",
    ]);
  });
});

test.describe("portfolio in production", () => {
  test("the work page is an honest holding page and is not indexable", async ({ page }) => {
    const response = await page.goto("/work");
    expect(response?.status()).toBe(200);
    await expect(page.getByText("Our portfolio is being prepared")).toBeVisible();
    await expect(page.locator('meta[name="robots"]')).toHaveAttribute("content", /noindex/);
    await expect(page.locator('main a[href^="/work/"]')).toHaveCount(0);
  });

  for (const slug of PROJECTS) {
    test(`/work/${slug} is a 404 while the project waits for approval`, async ({ page }) => {
      const response = await page.goto(`/work/${slug}`);
      expect(response?.status()).toBe(404);
      await expect(page.getByRole("heading", { level: 1, name: /does not exist/ })).toBeVisible();
      await expect(page.getByRole("link", { name: "Go to the homepage" })).toBeVisible();
    });
  }

  test("unknown service and project slugs return 404", async ({ page }) => {
    expect((await page.goto("/services/not-a-service"))?.status()).toBe(404);
    expect((await page.goto("/work/not-a-project"))?.status()).toBe(404);
  });

  test("navigation and footer do not offer Work while no project is public", async ({ page }) => {
    await page.goto("/services");
    await expect(page.getByRole("navigation", { name: "Primary" }).getByRole("link")).toHaveText([
      "Services",
      "Contact",
    ]);
    await expect(page.locator('footer a[href="/work"]')).toHaveCount(0);
    await expect(page.locator('footer a[href^="/services/"]')).toHaveCount(SERVICES.length);
  });
});

test.describe("sitemap and robots in production", () => {
  test("sitemap lists the homepage, services and service pages, and nothing hidden", async ({
    request,
  }) => {
    const xml = await (await request.get("/sitemap.xml")).text();
    const locs = [...xml.matchAll(/<loc>([^<]+)<\/loc>/g)].map((m) => m[1] ?? "");
    const paths = locs.map((l) => new URL(l).pathname);
    expect(paths).toContain("/");
    expect(paths).toContain("/services");
    for (const slug of SERVICES) expect(paths).toContain(`/services/${slug}`);
    expect(paths).not.toContain("/work");
    expect(paths.some((p) => p.startsWith("/work/"))).toBe(false);
    expect(paths).not.toContain("/contact");
    for (const l of locs) {
      expect(l).toBe(l.toLowerCase());
      expect(l.endsWith("/") && new URL(l).pathname !== "/").toBe(false);
    }
  });

  test("robots.txt still allows crawling and points at the sitemap", async ({ request }) => {
    const txt = await (await request.get("/robots.txt")).text();
    expect(txt).toMatch(/Allow: \//);
    expect(txt).toMatch(/Sitemap: .*\/sitemap\.xml/);
  });
});

test.describe("homepage is untouched", () => {
  test("/ still serves the approved M1 mockup, not an M4 page", async ({ page }) => {
    const response = await page.goto("/");
    expect(response?.status()).toBe(200);
    await expect(page.getByRole("heading", { name: "Selected work" })).toBeVisible();
    await expect(
      page.getByRole("heading", { name: "One partner. Six capabilities." }),
    ).toBeVisible();
    await expect(page.locator('a[href="#main"]')).toHaveCount(0);
  });
});
