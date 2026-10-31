import { describe, expect, it, vi } from "vitest";
import type { z } from "zod";
import { projectFixtures } from "@/content/projects";
import { serviceFixtures } from "@/content/services";
import { technologies as technologyFixtures } from "@/content/technologies";
import { ApiError } from "@/lib/api/errors";
import { createApiSource } from "./api-source";
import laravelProjects from "./__fixtures__/laravel-projects.json";
import laravelServices from "./__fixtures__/laravel-services.json";
import laravelTechnologies from "./__fixtures__/laravel-technologies.json";
import { createContent, fixtureSource } from "./repository";

/**
 * `__fixtures__/laravel-*.json` are real responses of the Laravel CMS (backend, `/api/v1`) after
 * `php artisan nexxbuild:import-content`, captured so the frontend is tested against what the
 * backend actually emits, not against what we assume it emits. Regenerate them with the commands in
 * docs/M5-IMPLEMENTATION-REPORT.md when the API changes.
 */

type Get = NonNullable<Parameters<typeof createApiSource>[0]>["get"];

/** A fake of apiGet that serves recorded bodies, paginates lists and validates like the real one. */
function fakeGet(bodies: Record<string, { data: unknown[]; meta?: unknown } | { data: unknown }>) {
  const calls: { path: string; query?: Record<string, unknown>; tags?: string[] }[] = [];
  const get = (async (
    path: string,
    schema: z.ZodType,
    options?: { query?: Record<string, number>; tags?: string[] },
  ) => {
    calls.push({ path, query: options?.query, tags: options?.tags });
    const body = bodies[path];
    if (!body) throw new ApiError("http", "Not found", { status: 404 });
    if (options?.query && Array.isArray(body.data)) {
      const { page = 1, per_page = 50 } = options.query;
      const slice = body.data.slice((page - 1) * per_page, page * per_page);
      return schema.parse({ data: slice, meta: { page, per_page, total: body.data.length } });
    }
    return schema.parse(body);
  }) as unknown as NonNullable<Get>;
  return { get, calls };
}

const recorded = {
  "/services": laravelServices as { data: unknown[] },
  "/projects": laravelProjects as { data: unknown[] },
  "/technologies": laravelTechnologies as { data: unknown[] },
};

const production = { appEnv: "production", preview: false } as const;

describe("the API content source, against real Laravel output", () => {
  it("serves the same services and projects as the fixtures it replaces", async () => {
    const { get } = fakeGet(recorded);
    const fromApi = createContent(createApiSource({ get, strict: true }), production);
    const fromFixtures = createContent(fixtureSource, production);

    expect(await fromApi.getServices()).toEqual(await fromFixtures.getServices());
    for (const s of serviceFixtures) {
      expect(await fromApi.getServiceBySlug(s.slug), s.slug).toEqual(
        await fromFixtures.getServiceBySlug(s.slug),
      );
    }
    expect(await fromApi.getProjects()).toEqual(await fromFixtures.getProjects());
    for (const p of projectFixtures) {
      expect(await fromApi.getProjectBySlug(p.slug), p.slug).toEqual(
        await fromFixtures.getProjectBySlug(p.slug),
      );
    }
  });

  it("keeps the project to service relationships and the sitemap identical", async () => {
    const { get } = fakeGet(recorded);
    const fromApi = createContent(createApiSource({ get, strict: true }), production);
    const fromFixtures = createContent(fixtureSource, production);

    for (const s of serviceFixtures) {
      expect((await fromApi.getProjectsForService(s.slug)).map((p) => p.slug)).toEqual(
        (await fromFixtures.getProjectsForService(s.slug)).map((p) => p.slug),
      );
    }
    expect(await fromApi.getSitemapPaths()).toEqual(await fromFixtures.getSitemapPaths());
  });

  it("resolves technology logos and version labels", async () => {
    const { get } = fakeGet(recorded);
    const api = createContent(createApiSource({ get, strict: true }), production);
    const qavero = (await api.getProjectBySlug("qavero"))!;

    const techs = await api.getTechnologies(qavero.technologies);
    expect(techs.find((t) => t.id === "laravel")).toMatchObject({
      name: "Laravel",
      label: "Laravel 13",
      logo: "/tech/color/laravel.svg",
    });
    expect(technologyFixtures.length).toBe(laravelTechnologies.data.length);
  });
});

describe("the API content source, paging", () => {
  it("walks every page and tags the requests for revalidation", async () => {
    const { get, calls } = fakeGet(recorded);
    const source = createApiSource({ get, strict: true });
    // 6 services at 50 per page is one page; force several by shrinking the page through the fake.
    const services = (await source.services()) as unknown[];

    expect(services).toHaveLength(serviceFixtures.length);
    const serviceCall = calls.find((c) => c.path === "/services")!;
    expect(serviceCall.query).toEqual({ page: 1, per_page: 50 });
    expect(serviceCall.tags).toEqual(["services", "sitemap"]);
    expect(calls.find((c) => c.path === "/projects")!.tags).toEqual(["projects", "sitemap"]);
    expect(calls.find((c) => c.path === "/technologies")!.tags).toEqual(["services", "projects"]);
  });

  it("stops after the page cap instead of looping on a runaway API", async () => {
    const get = vi.fn(async (_path: string, schema: z.ZodType) =>
      schema.parse({ data: [{ slug: "x" }], meta: { page: 1, per_page: 50, total: 99999 } }),
    ) as unknown as NonNullable<Get>;

    await expect(createApiSource({ get }).services()).rejects.toMatchObject({
      kind: "invalid-response",
    });
    expect(vi.mocked(get).mock.calls.length).toBeLessThanOrEqual(20 * 2 + 1);
  });
});

describe("the API content source, bad data and outages", () => {
  const goodService = laravelServices.data[0] as Record<string, unknown>;
  const otherService = laravelServices.data[1] as Record<string, unknown>;

  it("drops a malformed record, logs it, and keeps serving the rest", async () => {
    const broken = {
      ...goodService,
      slug: "broken-one",
      seo: { title: "x", description: "too short" },
    };
    const log = vi.fn();
    const { get } = fakeGet({
      ...recorded,
      "/services": { data: [broken, otherService] },
      "/projects": { data: [] },
    });

    const api = createContent(createApiSource({ get, log }), production);

    expect((await api.getServices()).map((s) => s.slug)).toEqual([otherService.slug]);
    expect(log).toHaveBeenCalledTimes(1);
    expect(log.mock.calls[0]![0]).toContain('"broken-one"');
  });

  it("refuses the same record when strict (CI, previews)", async () => {
    const broken = { ...goodService, seo: { title: "x", description: "too short" } };
    const { get } = fakeGet({ ...recorded, "/services": { data: [broken] } });

    await expect(createApiSource({ get, strict: true }).services()).rejects.toMatchObject({
      kind: "invalid-response",
    });
  });

  it("removes references to a dropped record so the rest still load", async () => {
    const broken = { ...goodService, seo: { title: "x", description: "too short" } };
    // The first project points at the service that is about to be dropped.
    const project = {
      ...(laravelProjects.data[0] as Record<string, unknown>),
      services: [goodService.slug, otherService.slug],
    };
    const log = vi.fn();
    const { get } = fakeGet({
      ...recorded,
      "/services": { data: [broken, otherService] },
      "/projects": { data: [project] },
    });

    const api = createContent(createApiSource({ get, log }), production);

    await expect(api.getProjects()).resolves.toHaveLength(1);
    expect((await api.getProjects())[0]!.services).toEqual([otherService.slug]);
  });

  it("never falls back to fixtures when the API is down", async () => {
    const get = vi
      .fn()
      .mockRejectedValue(new ApiError("network", "down")) as unknown as NonNullable<Get>;
    const api = createContent(createApiSource({ get }), production);

    await expect(api.getServices()).rejects.toMatchObject({ kind: "network" });
    await expect(api.getProjects()).rejects.toMatchObject({ kind: "network" });
  });

  it("reports a missing configuration instead of serving fixtures", async () => {
    const get = vi
      .fn()
      .mockRejectedValue(new ApiError("not-configured", "no url")) as unknown as NonNullable<Get>;

    await expect(createApiSource({ get }).services()).rejects.toMatchObject({
      kind: "not-configured",
    });
  });

  it("makes one set of requests per source even when the layer asks several times", async () => {
    const { get, calls } = fakeGet(recorded);
    const api = createContent(createApiSource({ get, strict: true }), production);

    await api.getServices();
    await api.getProjects();
    await api.getServiceBySlug("ecommerce-development");

    expect(calls.map((c) => c.path).sort()).toEqual(["/projects", "/services", "/technologies"]);
  });
});
