import { existsSync } from "node:fs";
import { join } from "node:path";
import { describe, expect, it } from "vitest";
import { projectFixtures } from "@/content/projects";
import { serviceFixtures } from "@/content/services";
import { technologies } from "@/content/technologies";
import { projectJsonLd, serviceJsonLd } from "@/lib/seo/jsonld";
import { assertConsistent, createContent, fixtureSource, type ContentSource } from "./repository";
import { projectSchema, serviceSchema, slugSchema } from "./schema";
import { isVisible, visibleOnly } from "./visibility";

const production = { appEnv: "production", preview: false } as const;
const productionWithPreviewFlag = { appEnv: "production", preview: true } as const;
const staging = { appEnv: "staging", preview: false } as const;
const stagingPreview = { appEnv: "staging", preview: true } as const;

describe("visibility", () => {
  it("published is visible everywhere", () => {
    for (const v of [production, staging, stagingPreview, productionWithPreviewFlag]) {
      expect(isVisible("published", v)).toBe(true);
    }
  });

  it("review is visible only in a non-production preview", () => {
    expect(isVisible("review", production)).toBe(false);
    expect(isVisible("review", staging)).toBe(false);
    expect(isVisible("review", stagingPreview)).toBe(true);
  });

  it("the preview flag can never expose review content in production", () => {
    expect(isVisible("review", productionWithPreviewFlag)).toBe(false);
  });

  it("draft is never visible", () => {
    for (const v of [production, staging, stagingPreview, productionWithPreviewFlag]) {
      expect(isVisible("draft", v)).toBe(false);
    }
    expect(visibleOnly([{ status: "draft" as const }], stagingPreview)).toEqual([]);
  });
});

describe("fixtures", () => {
  it("validate against the content schemas", () => {
    for (const s of serviceFixtures) expect(() => serviceSchema.parse(s)).not.toThrow();
    for (const p of projectFixtures) expect(() => projectSchema.parse(p)).not.toThrow();
  });

  it("are internally consistent (slugs, relations, technologies)", () => {
    expect(() =>
      assertConsistent(
        serviceSchema.array().parse(serviceFixtures),
        projectSchema.array().parse(projectFixtures),
        technologies,
      ),
    ).not.toThrow();
  });

  it("contain exactly the six approved services and four approved projects", () => {
    expect(serviceFixtures.map((s) => s.slug)).toEqual([
      "website-design-development",
      "ecommerce-development",
      "custom-software-web-applications",
      "mobile-app-development",
      "ai-business-automation",
      "api-systems-integration",
    ]);
    expect(projectFixtures.map((p) => p.slug).sort()).toEqual([
      "afrimall",
      "cadence-storefront",
      "photonnic",
      "qavero",
    ]);
  });

  it("never include Bizma or the Cadence admin", () => {
    const text = JSON.stringify(projectFixtures).toLowerCase();
    expect(text).not.toContain("bizma");
    expect(text).not.toMatch(/cadence[- ]admin/);
  });

  it("state no invented outcomes, prices or statistics", () => {
    for (const p of projectFixtures) expect(p.outcomes).toEqual([]);
    const copy = JSON.stringify([serviceFixtures, projectFixtures]);
    expect(copy).not.toMatch(/\d+\s?%/);
    expect(copy).not.toMatch(/[$£€]\s?\d/);
    expect(copy).not.toMatch(/guarantee|award|years of experience|best-in-class/i);
  });

  it("use unique SEO titles and descriptions", () => {
    const titles = [...serviceFixtures, ...projectFixtures].map((r) => r.seo.title);
    const descriptions = [...serviceFixtures, ...projectFixtures].map((r) => r.seo.description);
    expect(new Set(titles).size).toBe(titles.length);
    expect(new Set(descriptions).size).toBe(descriptions.length);
  });
});

describe("3D icons", () => {
  it("gives every service an icon that exists on disk, under the licensed folder", () => {
    for (const s of serviceFixtures) {
      expect(s.icon, s.slug).toMatch(/^\/3d\/icons\/[a-z-]+\.webp$/);
      expect(existsSync(join(process.cwd(), "public", s.icon!)), s.slug).toBe(true);
    }
    expect(existsSync(join(process.cwd(), "public/3d/icons/LICENSE.txt"))).toBe(true);
  });

  it("uses a different icon for each service", () => {
    const icons = serviceFixtures.map((s) => s.icon);
    expect(new Set(icons).size).toBe(icons.length);
  });
});

describe("slug rule", () => {
  it("accepts lowercase hyphenated slugs only", () => {
    expect(slugSchema.safeParse("custom-software").success).toBe(true);
    for (const bad of ["Custom", "a_b", "a b", "-a", "a-", "a--b", "", "a/b"]) {
      expect(slugSchema.safeParse(bad).success).toBe(false);
    }
  });
});

/** The shipped fixtures, but with every project held back, as before the owner approved them. */
const heldBack: ContentSource = {
  ...fixtureSource,
  projects: async () => projectFixtures.map((p) => ({ ...p, status: "review" })),
};

describe("content layer, production with the shipped fixtures", () => {
  const c = createContent(fixtureSource, production);

  it("shows the four approved projects and puts them in the sitemap source", async () => {
    expect((await c.getProjects()).map((p) => p.slug)).toEqual([
      "afrimall",
      "photonnic",
      "qavero",
      "cadence-storefront",
    ]);
    const paths = await c.getSitemapPaths();
    for (const p of projectFixtures) expect(paths).toContain(`/work/${p.slug}`);
  });

  it("attaches each project only to the services it evidences", async () => {
    expect((await c.getProjectsForService("ecommerce-development")).map((p) => p.slug)).toEqual([
      "cadence-storefront",
    ]);
    expect(await c.getProjectsForService("api-systems-integration")).toEqual([]);
  });
});

describe("content layer, production with projects held back", () => {
  const c = createContent(heldBack, production);

  it("lists all published services in order", async () => {
    const services = await c.getServices();
    expect(services).toHaveLength(6);
    expect(services.map((s) => s.order)).toEqual([1, 2, 3, 4, 5, 6]);
  });

  it("hides every project that is waiting for approval", async () => {
    expect(await c.getProjects()).toEqual([]);
    for (const p of projectFixtures) expect(await c.getProjectBySlug(p.slug)).toBeNull();
  });

  it("returns null for unknown slugs", async () => {
    expect(await c.getServiceBySlug("not-a-service")).toBeNull();
    expect(await c.getProjectBySlug("not-a-project")).toBeNull();
  });

  it("gives services no related projects and no sitemap entries for projects", async () => {
    expect(await c.getProjectsForService("ecommerce-development")).toEqual([]);
    const paths = await c.getSitemapPaths();
    expect(paths.some((p) => p.startsWith("/work/"))).toBe(false);
    expect(paths).toContain("/services/ecommerce-development");
  });
});

describe("content layer, preview", () => {
  const c = createContent(fixtureSource, stagingPreview);

  it("shows the four projects in order", async () => {
    expect((await c.getProjects()).map((p) => p.slug)).toEqual([
      "afrimall",
      "photonnic",
      "qavero",
      "cadence-storefront",
    ]);
  });

  it("derives the service to project relationship from the projects only", async () => {
    expect((await c.getProjectsForService("mobile-app-development")).map((p) => p.slug)).toEqual([
      "photonnic",
    ]);
    expect(
      (await c.getProjectsForService("custom-software-web-applications")).map((p) => p.slug),
    ).toEqual(["afrimall", "qavero"]);
    // No project evidences API integration (storefront payments are unconfirmed): empty, not padded.
    expect(await c.getProjectsForService("api-systems-integration")).toEqual([]);
  });

  it("relates projects only through a shared delivered service", async () => {
    const afrimall = await c.getProjectBySlug("afrimall");
    const related = await c.getRelatedProjects(afrimall!);
    expect(related.map((p) => p.slug)).toEqual(["qavero"]);
    const photonnic = await c.getProjectBySlug("photonnic");
    expect(await c.getRelatedProjects(photonnic!)).toEqual([]);
  });

  it("resolves services for a project and technologies with labels", async () => {
    const qavero = (await c.getProjectBySlug("qavero"))!;
    expect((await c.getServicesForProject(qavero)).map((s) => s.slug)).toEqual([
      "custom-software-web-applications",
      "ai-business-automation",
    ]);
    const techs = await c.getTechnologies(qavero.technologies);
    expect(techs.find((t) => t.id === "laravel")?.label).toBe("Laravel 13");
    expect(techs.find((t) => t.id === "threejs")?.logo).toBeUndefined();
  });
});

describe("content layer, validation at the boundary", () => {
  const withProjects = (projects: unknown): ContentSource => ({
    ...fixtureSource,
    projects: async () => projects,
  });

  it("rejects a record that breaks the schema", async () => {
    const bad = [{ ...projectFixtures[0], slug: "Not A Slug" }];
    await expect(createContent(withProjects(bad), stagingPreview).getProjects()).rejects.toThrow();
  });

  it("rejects an image without alt text", async () => {
    const first = projectFixtures[0]!;
    const bad = [{ ...first, cover: { ...first.cover!, alt: "" } }];
    await expect(createContent(withProjects(bad), stagingPreview).getProjects()).rejects.toThrow();
  });

  it("rejects a project that lists an unknown service", async () => {
    const bad = [{ ...projectFixtures[0], services: ["does-not-exist"] }];
    await expect(createContent(withProjects(bad), stagingPreview).getProjects()).rejects.toThrow(
      /unknown service/,
    );
  });

  it("rejects duplicate slugs", async () => {
    const dupes = [projectFixtures[0], projectFixtures[0]];
    await expect(createContent(withProjects(dupes), stagingPreview).getProjects()).rejects.toThrow(
      /Duplicate project slug/,
    );
  });

  it("copes with optional fields being absent", async () => {
    const first = projectFixtures[0]!;
    const sparse = [
      {
        ...first,
        status: "published",
        cover: null,
        context: [],
        work: [],
        solution: [],
        technologies: [],
        screenshots: [],
        externalUrl: undefined,
      },
    ];
    const c = createContent(withProjects(sparse), production);
    const project = await c.getProjectBySlug("afrimall");
    expect(project?.cover).toBeNull();
    expect(project?.screenshots).toEqual([]);
    expect(project?.externalUrl).toBeUndefined();
  });

  it("shows a published project and drops a draft in every environment", async () => {
    const first = projectFixtures[0]!;
    const second = projectFixtures[1]!;
    const mixed = [
      { ...first, status: "published" },
      { ...second, status: "draft" },
    ];
    for (const v of [production, stagingPreview]) {
      const c = createContent(withProjects(mixed), v);
      expect((await c.getProjects()).map((p) => p.slug)).toEqual(["afrimall"]);
      expect(await c.getProjectBySlug("photonnic")).toBeNull();
      expect(await c.getSitemapPaths()).not.toContain("/work/photonnic");
    }
  });
});

describe("structured data for services and projects", () => {
  const origin = "https://nexxbuild.org";

  it("service JSON-LD references the existing Organization and states no price or rating", () => {
    const ld = serviceJsonLd(origin, {
      slug: "mobile-app-development",
      name: "Mobile applications",
      description: "Phone-first apps.",
    });
    expect(ld["@type"]).toBe("Service");
    expect(ld.url).toBe("https://nexxbuild.org/services/mobile-app-development");
    expect(ld.provider).toEqual({ "@id": "https://nexxbuild.org/#organization" });
    for (const k of ["offers", "aggregateRating", "review", "areaServed", "priceRange"]) {
      expect(ld).not.toHaveProperty(k);
    }
  });

  it("project JSON-LD claims no author, client, date or result", () => {
    const ld = projectJsonLd(origin, {
      slug: "qavero",
      name: "Qavero",
      description: "A workflow platform.",
      imageUrl: "/work/qavero-canvas.webp",
      keywords: ["Laravel", "React"],
    });
    expect(ld["@type"]).toBe("CreativeWork");
    expect(ld.image).toBe("https://nexxbuild.org/work/qavero-canvas.webp");
    expect(ld.keywords).toBe("Laravel, React");
    for (const k of ["author", "creator", "datePublished", "aggregateRating", "review", "client"]) {
      expect(ld).not.toHaveProperty(k);
    }
  });
});
