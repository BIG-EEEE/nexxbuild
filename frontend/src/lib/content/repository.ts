import "server-only";
import { cache } from "react";
import { getEnv } from "@/lib/env";
import { createApiSource } from "./api-source";
import { engagementSteps } from "@/content/process";
import { projectFixtures } from "@/content/projects";
import { serviceFixtures } from "@/content/services";
import { technologies as technologyFixtures } from "@/content/technologies";
import {
  projectListSchema,
  serviceListSchema,
  technologyListSchema,
  type Project,
  type ProjectSummary,
  type Service,
  type ServiceSummary,
  type Technology,
  type TechnologyRef,
} from "./schema";
import { visibleOnly, type Visibility } from "./visibility";

/**
 * Where raw records come from. Today: local fixtures (src/content). From M5: the Laravel public
 * API (docs/API-CONTRACT.md), validated by the very same schemas. Pages never import fixtures; they
 * call the functions returned by `createContent`, so replacing the source changes no layout.
 */
export type ContentSource = {
  services(): Promise<unknown>;
  projects(): Promise<unknown>;
  technologies(): Promise<unknown>;
};

export const fixtureSource: ContentSource = {
  services: async () => serviceFixtures,
  projects: async () => projectFixtures,
  technologies: async () => technologyFixtures,
};

export type ResolvedTechnology = Technology & { label?: string };

/** Fails loudly at build time on a broken reference, instead of rendering a dead link. */
export function assertConsistent(services: Service[], projects: Project[], techs: Technology[]) {
  const unique = (what: string, slugs: string[]) => {
    const dupes = slugs.filter((s, i) => slugs.indexOf(s) !== i);
    if (dupes.length) throw new Error(`Duplicate ${what} slug: ${dupes.join(", ")}`);
  };
  unique(
    "service",
    services.map((s) => s.slug),
  );
  unique(
    "project",
    projects.map((p) => p.slug),
  );
  unique(
    "technology",
    techs.map((t) => t.id),
  );
  const serviceSlugs = new Set(services.map((s) => s.slug));
  const techIds = new Set(techs.map((t) => t.id));
  for (const s of services) {
    for (const r of s.relatedServices) {
      if (!serviceSlugs.has(r))
        throw new Error(`Service ${s.slug} relates to unknown service ${r}`);
      if (r === s.slug) throw new Error(`Service ${s.slug} relates to itself`);
    }
    for (const t of s.technologies)
      if (!techIds.has(t.id)) throw new Error(`Service ${s.slug} uses unknown technology ${t.id}`);
  }
  for (const p of projects) {
    for (const r of p.services)
      if (!serviceSlugs.has(r)) throw new Error(`Project ${p.slug} lists unknown service ${r}`);
    for (const t of p.technologies)
      if (!techIds.has(t.id)) throw new Error(`Project ${p.slug} uses unknown technology ${t.id}`);
  }
}

const summaryOfService = (s: Service): ServiceSummary => ({
  slug: s.slug,
  name: s.name,
  tier: s.tier,
  order: s.order,
  summary: s.summary,
  ...(s.icon ? { icon: s.icon } : {}),
  status: s.status,
});

const summaryOfProject = (p: Project): ProjectSummary => ({
  slug: p.slug,
  name: p.name,
  category: p.category,
  summary: p.summary,
  cover: p.cover,
  services: p.services,
  order: p.order,
  status: p.status,
});

const byOrder = <T extends { order: number }>(a: T, b: T) => a.order - b.order;

/**
 * Builds the content-access layer over a source and a visibility policy. Everything returned has
 * already passed schema validation and the visibility rule, and relationships are resolved only
 * to records that are themselves visible, so a public page can never link to a hidden one.
 */
export function createContent(source: ContentSource, visibility: Visibility) {
  const loaded = (async () => {
    const [rawServices, rawProjects, rawTech] = await Promise.all([
      source.services(),
      source.projects(),
      source.technologies(),
    ]);
    const services = serviceListSchema.parse(rawServices);
    const projects = projectListSchema.parse(rawProjects);
    const techs = technologyListSchema.parse(rawTech);
    assertConsistent(services, projects, techs);
    return { services, projects, techs };
  })();

  const visibleServices = async () =>
    visibleOnly((await loaded).services, visibility).sort(byOrder);
  const visibleProjects = async () =>
    visibleOnly((await loaded).projects, visibility).sort(byOrder);

  return {
    async getServices(): Promise<ServiceSummary[]> {
      return (await visibleServices()).map(summaryOfService);
    },

    async getServiceBySlug(slug: string): Promise<Service | null> {
      return (await visibleServices()).find((s) => s.slug === slug) ?? null;
    },

    async getProjects(): Promise<ProjectSummary[]> {
      return (await visibleProjects()).map(summaryOfProject);
    },

    async getProjectBySlug(slug: string): Promise<Project | null> {
      return (await visibleProjects()).find((p) => p.slug === slug) ?? null;
    },

    /** Projects that evidence a service. Derived from `project.services`, the single source. */
    async getProjectsForService(serviceSlug: string): Promise<ProjectSummary[]> {
      return (await visibleProjects())
        .filter((p) => p.services.includes(serviceSlug))
        .map(summaryOfProject);
    },

    /** The visible services a project delivered. Hidden services are dropped, not linked. */
    async getServicesForProject(project: Pick<Project, "services">): Promise<ServiceSummary[]> {
      const visible = await visibleServices();
      return project.services
        .map((slug) => visible.find((s) => s.slug === slug))
        .filter((s): s is Service => Boolean(s))
        .map(summaryOfService);
    },

    async getRelatedServices(
      service: Pick<Service, "slug" | "relatedServices">,
    ): Promise<ServiceSummary[]> {
      const visible = await visibleServices();
      return service.relatedServices
        .filter((slug) => slug !== service.slug)
        .map((slug) => visible.find((s) => s.slug === slug))
        .filter((s): s is Service => Boolean(s))
        .map(summaryOfService);
    },

    /** Other visible projects that share at least one delivered service, most overlap first. */
    async getRelatedProjects(
      project: Pick<Project, "slug" | "services">,
      limit = 3,
    ): Promise<ProjectSummary[]> {
      const shared = (p: Project) => p.services.filter((s) => project.services.includes(s)).length;
      return (await visibleProjects())
        .filter((p) => p.slug !== project.slug && shared(p) > 0)
        .sort((a, b) => shared(b) - shared(a) || a.order - b.order)
        .slice(0, limit)
        .map(summaryOfProject);
    },

    async getTechnologies(refs: readonly TechnologyRef[]): Promise<ResolvedTechnology[]> {
      const { techs } = await loaded;
      return refs.flatMap((ref) => {
        const tech = techs.find((t) => t.id === ref.id);
        return tech ? [{ ...tech, ...(ref.label ? { label: ref.label } : {}) }] : [];
      });
    },

    /** Paths for the sitemap: visible records only, so hidden content is never advertised. */
    async getSitemapPaths(): Promise<string[]> {
      const [services, projects] = await Promise.all([visibleServices(), visibleProjects()]);
      return [
        ...services.map((s) => `/services/${s.slug}`),
        ...projects.map((p) => `/work/${p.slug}`),
      ];
    },

    /** Shared engagement steps, overridable per service. */
    engagementSteps: () => engagementSteps,
  };
}

function build(source: ContentSource) {
  const env = getEnv();
  return createContent(source, { appEnv: env.APP_ENV, preview: env.CONTENT_PREVIEW });
}

let fixtureInstance: ReturnType<typeof createContent> | undefined;

/**
 * API content is built once per request (React `cache`), never once per process: the layer
 * memoises what it loaded, so a process-wide instance would keep serving the first response and
 * ignore the CMS's revalidation. The underlying fetches go through Next's tagged data cache, so a
 * request normally costs no network call.
 */
const apiInstance = cache(() => build(createApiSource()));

/** The content layer for this deployment: fixtures by default, the Laravel CMS with CONTENT_SOURCE=api. */
export function content() {
  if (getEnv().CONTENT_SOURCE === "api") return apiInstance();
  return (fixtureInstance ??= build(fixtureSource));
}
