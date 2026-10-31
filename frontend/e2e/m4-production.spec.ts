import { expect, test } from "@playwright/test";

/**
 * M4 in PRODUCTION mode (APP_ENV=production, CONTENT_PREVIEW=false): what visitors and search
 * engines get. Services and the four approved projects are public. The hiding mechanism for
 * unapproved projects (status "review") is covered by the unit tests in
 * src/lib/content/content.test.ts, because every shipped record is now published.
 * Run with E2E_MODE=production (the default).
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
    await expect(page.getByRole("heading", { level: 2, name: "Things we build" })).toBeVisible();
    await expect(page.getByRole("heading", { level: 2, name: /Capabilities/ })).toBeVisible();
    await expect(page.getByText("Preview only")).toHaveCount(0);
  });

  test("overview shows the four projects behind the services", async ({ page }) => {
    await page.goto("/services");
    await expect(page.getByRole("heading", { name: /Work behind these services/ })).toBeVisible();
    for (const slug of PROJECTS) {
      await expect(page.locator(`#work a[href="/work/${slug}"]`)).toHaveCount(1);
    }
  });

  for (const slug of SERVICES) {
    test(`service page ${slug} renders with metadata and a way to enquire`, async ({ page }) => {
      const response = await page.goto(`/services/${slug}`);
      expect(response?.status()).toBe(200);
      await expect(page.getByRole("heading", { level: 1 })).toHaveCount(1);
      await expect(page.getByRole("navigation", { name: "Breadcrumb" })).toContainText("Services");
      expect(await page.locator("head title").textContent()).toMatch(/\| NexxBuild$/);
      await expect(page.locator('link[rel="canonical"]')).toHaveAttribute(
        "href",
        new RegExp(`/services/${slug}$`),
      );
      await expect(page.locator('meta[name="robots"]')).toHaveAttribute(
        "content",
        /^index, follow/,
      );
      await expect(page.locator('main a[href="/contact"]').first()).toBeVisible();
    });
  }

  test("service titles and descriptions are all different", async ({ page }) => {
    const titles = new Set<string>();
    const descriptions = new Set<string>();
    for (const slug of SERVICES) {
      await page.goto(`/services/${slug}`);
      titles.add((await page.locator("head title").textContent()) ?? "");
      descriptions.add(
        (await page.locator('meta[name="description"]').getAttribute("content")) ?? "",
      );
    }
    expect(titles.size).toBe(SERVICES.length);
    expect(descriptions.size).toBe(SERVICES.length);
  });

  test("related work is attached only to the services a project evidences", async ({ page }) => {
    await page.goto("/services/mobile-app-development");
    await expect(page.locator("#related-work a[href^='/work/']")).toHaveCount(1);
    await expect(page.locator("#related-work a[href='/work/photonnic']")).toHaveCount(1);
    await page.goto("/services/custom-software-web-applications");
    await expect(page.locator("#related-work a[href^='/work/']")).toHaveCount(2);
    // Nothing evidences API integration (storefront payments are unconfirmed): no related work.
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
    expect(blocks.map((b) => b["@type"]).sort()).toEqual(["BreadcrumbList", "Service"]);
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
  test("the work page lists the four projects and is indexable", async ({ page }) => {
    const response = await page.goto("/work");
    expect(response?.status()).toBe(200);
    for (const slug of PROJECTS) {
      await expect(page.locator(`main a[href="/work/${slug}"]`)).toHaveCount(1);
    }
    await expect(page.locator('meta[name="robots"]')).toHaveAttribute("content", /^index, follow/);
    await expect(page.locator("body")).not.toContainText(/bizma/i);
    await expect(page.locator("body")).not.toContainText(/cadence admin/i);
    await expect(page.getByText("Preview only")).toHaveCount(0);
  });

  for (const slug of PROJECTS) {
    test(`project page ${slug} is public, indexable and states no invented result`, async ({
      page,
    }) => {
      const response = await page.goto(`/work/${slug}`);
      expect(response?.status()).toBe(200);
      await expect(page.getByRole("heading", { level: 1 })).toHaveCount(1);
      await expect(page.locator('meta[name="robots"]')).toHaveAttribute(
        "content",
        /^index, follow/,
      );
      await expect(page.locator('link[rel="canonical"]')).toHaveAttribute(
        "href",
        new RegExp(`/work/${slug}$`),
      );
      await expect(page.getByText("Preview only")).toHaveCount(0);
      await expect(page.getByRole("heading", { name: "Results" })).toHaveCount(0);
      await expect(page.getByRole("link", { name: /Visit the live site/ })).toHaveCount(0);
      const blocks = (
        await page
          .locator('script[type="application/ld+json"]')
          .evaluateAll((els) => els.map((e) => JSON.parse(e.textContent ?? "{}")))
      ).flat();
      expect(blocks.map((b) => b["@type"]).sort()).toEqual(["BreadcrumbList", "CreativeWork"]);
      for (const k of ["author", "creator", "datePublished", "aggregateRating", "review"]) {
        expect(blocks.find((b) => b["@type"] === "CreativeWork")).not.toHaveProperty(k);
      }
    });
  }

  test("project pages link to the services they evidence", async ({ page }) => {
    await page.goto("/work/qavero");
    const delivered = await page
      .locator("#overview a[href^='/services/']")
      .evaluateAll((els) => els.map((e) => e.getAttribute("href")));
    expect(delivered).toEqual([
      "/services/custom-software-web-applications",
      "/services/ai-business-automation",
    ]);
  });

  test("unknown service and project slugs return 404 with a recovery link", async ({ page }) => {
    for (const path of ["/services/not-a-service", "/work/not-a-project"]) {
      const response = await page.goto(path);
      expect(response?.status(), path).toBe(404);
      await expect(page.getByRole("link", { name: "Go to the homepage" })).toBeVisible();
    }
  });

  test("navigation offers About us and the footer lists the homepage services", async ({
    page,
  }) => {
    await page.goto("/services");
    await expect(page.getByRole("navigation", { name: "Primary" }).getByRole("link")).toHaveText([
      "About us",
      "Stack",
      "Services",
      "Process",
      "Reviews",
      "Contact",
    ]);
    await expect(page.locator('footer a[href="/work"]')).toHaveCount(1);
    // The homepage footer lists four services (Websites, E-commerce, Custom software, AI automation).
    await expect(page.locator('footer a[href^="/services/"]')).toHaveCount(4);
  });
});

test.describe("sticky header", () => {
  for (const theme of ["dark", "light"] as const) {
    for (const width of [390, 1440]) {
      test(`is opaque and nothing shows through it when scrolled: ${theme} at ${width}px`, async ({
        page,
      }) => {
        await page.addInitScript((t) => localStorage.setItem("nx-theme", t), theme);
        await page.setViewportSize({ width, height: 800 });
        await page.goto("/work");
        await page.evaluate(() => window.scrollTo({ top: 900, behavior: "instant" }));
        await page.waitForTimeout(300);
        const header = page.locator("body > header");
        const bg = await header.evaluate((el) => getComputedStyle(el).backgroundColor);
        // rgb(...) with no alpha, or an explicit alpha of 1: fully opaque.
        expect(bg).toMatch(/^rgb\(\d+, \d+, \d+\)$|^rgba\(\d+, \d+, \d+, 1\)$/);
        expect(bg).toBe(theme === "dark" ? "rgb(17, 26, 24)" : "rgb(255, 255, 255)");
        const box = (await header.boundingBox())!;
        expect(box.y).toBe(0);
        // Probe the bar edge to edge (including the gaps between its controls): always the header.
        for (const x of [4, width / 2, width - 4]) {
          for (const y of [2, box.height - 2]) {
            const hit = await page.evaluate(
              ([px, py]) => document.elementFromPoint(px!, py!)?.closest("header") !== null,
              [x, y],
            );
            expect(hit, `(${x}, ${y})`).toBe(true);
          }
        }
      });
    }
  }
});

test.describe("header, footer and theme match the homepage", () => {
  test("announcement bar carries the homepage messages", async ({ page }) => {
    await page.goto("/work");
    const bar = page.getByRole("region", { name: "Announcement" });
    await expect(bar).toContainText("Start a project and tell us what you need to build");
    await expect(bar).toContainText("Websites, custom software and AI automation under one roof");
  });

  test("header has the configured nav and the same buttons", async ({ page }) => {
    await page.setViewportSize({ width: 1440, height: 900 });
    await page.goto("/work");
    const nav = page.getByRole("navigation", { name: "Primary" });
    await expect(nav.getByRole("link")).toHaveText([
      "Services",
      "About us",
      "Stack",
      "Process",
      "Reviews",
      "Contact",
    ]);
    await expect(page.locator('header a[href="/work"]', { hasText: "Our work" })).toHaveCount(1);
    await expect(
      page.locator('header a[href="/contact"]', { hasText: "Start a project" }),
    ).toHaveCount(1);
    // Stack, Process and Reviews are sections of the homepage.
    await expect(nav.locator('a[href="/#stack"]')).toHaveCount(1);
  });

  test("the theme switch is a left rail on desktop and a header button below 1025px", async ({
    page,
  }) => {
    await page.setViewportSize({ width: 1440, height: 900 });
    await page.goto("/services/mobile-app-development");
    const rail = page.getByRole("group", { name: "Colour theme" });
    await expect(rail).toBeVisible();
    const box = (await rail.boundingBox())!;
    expect(box.x).toBeLessThan(40);
    expect(box.y).toBeGreaterThan(300);
    await expect(page.getByRole("button", { name: /^Switch to (light|dark) theme$/ })).toBeHidden();
    await page.setViewportSize({ width: 1024, height: 800 });
    await expect(rail).toBeHidden();
    await expect(page.getByRole("button", { name: "Switch to light theme" })).toBeVisible();
    await page.setViewportSize({ width: 390, height: 800 });
    await expect(page.getByRole("button", { name: "Switch to light theme" })).toBeVisible();
  });

  test("the chosen theme follows the visitor between the homepage and the inner pages", async ({
    page,
  }) => {
    await page.setViewportSize({ width: 1440, height: 900 });
    await page.goto("/services");
    await page.getByRole("button", { name: "Light theme" }).click();
    await expect(page.locator("html")).toHaveAttribute("data-theme", "light");
    await page.goto("/");
    await expect(page.locator("html")).toHaveAttribute("data-theme", "light");
    await page.locator(".toggle .dk").click();
    await page.goto("/work/qavero");
    await expect(page.locator("html")).toHaveAttribute("data-theme", "dark");
  });

  test("footer has the homepage columns, logo, statement and copyright", async ({ page }) => {
    await page.goto("/work/qavero");
    const footer = page.locator("footer");
    for (const heading of ["Services", "Company", "Contact"]) {
      await expect(footer.getByText(heading, { exact: true })).toBeVisible();
    }
    const links: Array<[string, string]> = [
      ["/services/website-design-development", "Websites"],
      ["/services/ecommerce-development", "E-commerce"],
      ["/services/custom-software-web-applications", "Custom software"],
      ["/services/ai-business-automation", "AI automation"],
      ["/work", "Work"],
      ["/#process", "Process"],
      ["/contact", "Start a project"],
    ];
    for (const [href, label] of links) {
      await expect(footer.locator(`a[href="${href}"]`)).toContainText(label);
    }
    await expect(footer).toContainText("Built for What's Next. Software, web and automation.");
    await expect(footer).toContainText("© NexxBuild. All rights reserved.");
    await expect(footer.locator("[data-decorative]")).toContainText("Built Different.");
  });
});

test.describe("contact page", () => {
  test("has the redesigned layout with a heading hierarchy and no invented contact details", async ({
    page,
  }) => {
    await page.goto("/contact");
    await expect(page.getByRole("heading", { level: 1 })).toHaveText(
      /Let.s build something meaningful/,
    );
    await expect(
      page.getByRole("heading", { level: 2, name: /Tell us what you need/ }),
    ).toBeVisible();
    await expect(
      page.getByRole("heading", { level: 3, name: "Straight to us, no one else" }),
    ).toBeVisible();
    await expect(page.getByRole("navigation", { name: "Breadcrumb" })).toContainText(
      "Start a project",
    );
    // The vertical word and the 3D icons are decoration.
    const heroImages = await page
      .locator('section[aria-labelledby="contact-title"] img')
      .evaluateAll((els) => els.map((e) => e.getAttribute("alt")));
    expect(heroImages.length).toBeGreaterThan(0);
    expect(heroImages.every((alt) => alt === "")).toBe(true);
    // Only the details the owner supplied are shown: two emails (plus the form note) and two phones.
    await expect(page.locator("main a[href^='mailto:']")).toHaveCount(3);
    await expect(page.locator("main a[href^='tel:']")).toHaveCount(2);
    // No social profiles or postal address have been supplied, so none is shown.
    await expect(page.locator("main a[href*='facebook'], main a[href*='linkedin']")).toHaveCount(0);
  });

  test("the form has the enquiry fields, is labelled, and is honest that sending is off", async ({
    page,
  }) => {
    await page.goto("/contact");
    for (const label of [
      "Name",
      "Work email",
      "Company",
      "What do you need?",
      "Timeline",
      "Budget",
      "About your project",
    ]) {
      await expect(page.getByLabel(label, { exact: false }).first()).toBeVisible();
    }
    const options = await page.getByLabel("What do you need?").locator("option").allTextContents();
    expect(options).toContain("Mobile applications");
    expect(options).toContain("Not sure yet");
    await expect(page.getByRole("button", { name: "Send enquiry" })).toBeDisabled();
    await expect(page.getByText(/Online sending opens soon/)).toBeVisible();
  });

  test("validation explains each problem when the form is submitted", async ({ page }) => {
    await page.goto("/contact");
    await page.getByLabel("Name").first().fill("A");
    await page.getByLabel("Work email").fill("not-an-email");
    await page.getByLabel("A link to an example").fill("nonsense");
    // Sending is switched off (the button is disabled), so submit the form directly to run the checks.
    await page.locator("form").evaluate((f) => (f as HTMLFormElement).requestSubmit());
    await expect(page.locator("form [role=alert]")).toHaveCount(3);
    await expect(page.getByText("Enter a valid work email.")).toBeVisible();
    await expect(page.getByText(/Enter a full link/)).toBeVisible();
  });

  test("the vital cards show the supplied emails, numbers and an active status", async ({
    page,
  }) => {
    await page.goto("/contact");
    const card = (name: string) =>
      page.locator("main li", { has: page.getByRole("heading", { level: 3, name }) });
    const email = card("Email");
    await expect(email.locator('a[href="mailto:enquiries@nexxbuild.org"]')).toHaveText(
      "enquiries@nexxbuild.org",
    );
    await expect(email.locator('a[href="mailto:sales@nexxbuild.org"]')).toHaveText(
      "sales@nexxbuild.org",
    );
    const phone = card("Contact");
    await expect(phone.locator('a[href="tel:+233591932184"]')).toHaveText("+233 59 193 2184");
    await expect(phone.locator('a[href="tel:+233535625178"]')).toHaveText("+233 53 562 5178");
    const hours = card("Working hours");
    // The status is stated in words; the dot beside it is decorative and pings.
    await expect(hours.getByText("Available", { exact: true })).toBeVisible();
    const dot = hours.locator(".nx-ping");
    await expect(dot).toHaveCount(1);
    expect(await dot.evaluate((el) => getComputedStyle(el).animationName)).toBe("nx-ping");
  });

  test("the status dot stops under reduced motion and when the pause control is used", async ({
    browser,
  }) => {
    const reduced = await browser.newContext({ reducedMotion: "reduce" });
    const p1 = await reduced.newPage();
    await p1.goto("/contact");
    expect(await p1.locator(".nx-ping").evaluate((el) => getComputedStyle(el).animationName)).toBe(
      "none",
    );
    await reduced.close();
    const page = await browser.newPage();
    await page.goto("/contact");
    await page.getByRole("button", { name: "Pause animations" }).click();
    await expect(page.locator(".nx-ping")).toHaveCSS("animation-play-state", "paused");
    await page.close();
  });

  test("the hero shows the Get in Touch word on the far right and one chat icon", async ({
    page,
  }) => {
    await page.setViewportSize({ width: 1440, height: 900 });
    await page.goto("/contact");
    const word = page.locator("[data-decorative]", { hasText: "Get in Touch" });
    await expect(word).toBeVisible();
    const panel = (await page
      .locator('section[aria-labelledby="contact-title"] > div > div')
      .first()
      .boundingBox())!;
    const box = (await word.boundingBox())!;
    // Fully inside the panel, hugging its right edge, and clear of the breadcrumb tab at the bottom.
    expect(box.x + box.width).toBeLessThanOrEqual(panel.x + panel.width);
    expect(box.x + box.width).toBeGreaterThan(panel.x + panel.width - 60);
    expect(box.y).toBeGreaterThanOrEqual(panel.y);
    expect(box.y + box.height).toBeLessThan(panel.y + panel.height - 40);
    const icons = await page
      .locator('section[aria-labelledby="contact-title"] img')
      .evaluateAll((els) => els.map((e) => e.getAttribute("src") ?? ""));
    expect(icons).toHaveLength(1);
    expect(icons[0]).toContain("chat-text");
  });

  test("the form accepts attachments by browsing or dropping, within stated limits", async ({
    page,
  }) => {
    await page.goto("/contact");
    await expect(page.getByText("Attach a file").first()).toBeVisible();
    const input = page.locator('input[type="file"]');
    await expect(input).toHaveAttribute("multiple", "");
    await input.setInputFiles([
      { name: "brief.pdf", mimeType: "application/pdf", buffer: Buffer.from("%PDF-1.4 test") },
      { name: "logo.png", mimeType: "image/png", buffer: Buffer.from("png-bytes") },
    ]);
    const list = page.getByRole("list", { name: "Attached files" });
    await expect(list.getByRole("listitem")).toHaveCount(2);
    await page.getByRole("button", { name: "Remove brief.pdf" }).click();
    await expect(list.getByRole("listitem")).toHaveCount(1);
    await expect(list).toContainText("logo.png");
    // A type that is not accepted is refused and explained in words.
    await input.setInputFiles({
      name: "run.exe",
      mimeType: "application/octet-stream",
      buffer: Buffer.from("x"),
    });
    await expect(page.getByRole("alert").filter({ hasText: "run.exe" })).toContainText(
      "not accepted",
    );
  });

  test("the work panel leads to the work page", async ({ page }) => {
    await page.goto("/contact");
    await expect(page.locator("main a[href='/work']", { hasText: "See our work" })).toHaveCount(1);
    expect(await page.locator("main section").last().locator("img").count()).toBe(2);
  });

  test("the hero has no horizontal overflow and the breadcrumb tab stays inside the panel", async ({
    page,
  }) => {
    for (const width of [360, 768, 1440]) {
      await page.setViewportSize({ width, height: 900 });
      await page.goto("/contact");
      expect(
        await page.evaluate(
          () => document.documentElement.scrollWidth - document.documentElement.clientWidth,
        ),
        `${width}px`,
      ).toBe(0);
      const panel = (await page
        .locator('section[aria-labelledby="contact-title"] > div > div')
        .first()
        .boundingBox())!;
      const tab = (await page.getByRole("navigation", { name: "Breadcrumb" }).boundingBox())!;
      expect(tab.x + tab.width).toBeLessThanOrEqual(panel.x + panel.width + 1);
      expect(tab.y + tab.height).toBeLessThanOrEqual(panel.y + panel.height + 1);
    }
  });
});

test.describe("sitemap and robots in production", () => {
  test("sitemap lists every public page and nothing else", async ({ request }) => {
    const xml = await (await request.get("/sitemap.xml")).text();
    const locs = [...xml.matchAll(/<loc>([^<]+)<\/loc>/g)].map((m) => m[1] ?? "");
    const paths = locs.map((l) => new URL(l).pathname);
    expect(paths).toContain("/");
    expect(paths).toContain("/services");
    expect(paths).toContain("/work");
    for (const slug of SERVICES) expect(paths).toContain(`/services/${slug}`);
    for (const slug of PROJECTS) expect(paths).toContain(`/work/${slug}`);
    expect(paths).not.toContain("/contact");
    expect(new Set(paths).size).toBe(paths.length);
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

test.describe("homepage is the approved mockup, linked to the new pages", () => {
  test("/ still serves the approved M1 mockup, not an M4 page", async ({ page }) => {
    const response = await page.goto("/");
    expect(response?.status()).toBe(200);
    await expect(page.getByRole("heading", { name: "Selected work" })).toBeVisible();
    await expect(
      page.getByRole("heading", { name: "One partner. Six capabilities." }),
    ).toBeVisible();
    await expect(page.locator('a[href="#main"]')).toHaveCount(0);
  });

  test("project and service titles lead to their pages", async ({ page }) => {
    await page.goto("/");
    for (const slug of PROJECTS) {
      await expect(page.locator(`#work a.tl[href="/work/${slug}"]`)).toHaveCount(1);
    }
    for (const slug of SERVICES) {
      await expect(page.locator(`#services a.tl[href="/services/${slug}"]`)).toHaveCount(1);
    }
  });

  test("work buttons lead to /work and the footer reaches the service pages", async ({ page }) => {
    await page.goto("/");
    expect(await page.locator('a[href="/work"]').count()).toBeGreaterThanOrEqual(5);
    for (const slug of [
      "website-design-development",
      "ecommerce-development",
      "custom-software-web-applications",
      "ai-business-automation",
    ]) {
      await expect(page.locator(`footer a[href="/services/${slug}"]`)).toHaveCount(1);
    }
  });

  test("every start-a-project button leads to the contact page", async ({ page }) => {
    await page.goto("/");
    // Header, phone menu, hero, final call to action and footer: none may be a dead "#" or an anchor.
    // (The two "Contact" links in the nav and the menu are separate and not counted here.)
    const buttons = page.locator('a[href="/contact"]', {
      hasText: /Start a project|Tell us about your project/,
    });
    expect(await buttons.count()).toBe(5);
    await expect(
      page.locator('a.btn-a[href="#contact"], a.btn-a[href="#"], a.btn-p[href="#contact"]'),
    ).toHaveCount(0);
    await page.getByRole("link", { name: "Start a project" }).first().click();
    await expect(page).toHaveURL(/\/contact$/);
    await page.goBack();
    await page.getByRole("link", { name: "Tell us about your project" }).click();
    await expect(page).toHaveURL(/\/contact$/);
  });

  test("clicking a project title and a service title navigates", async ({ page }) => {
    await page.goto("/");
    await page.locator('#work a.tl[href="/work/qavero"]').click();
    await expect(page).toHaveURL(/\/work\/qavero$/);
    await expect(page.getByRole("heading", { level: 1, name: "Qavero" })).toBeVisible();
    await page.goBack();
    await page.locator('#services a.tl[href="/services/mobile-app-development"]').click();
    await expect(page).toHaveURL(/\/services\/mobile-app-development$/);
  });
});
