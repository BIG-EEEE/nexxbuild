import "server-only";
import { z } from "zod";
import { apiGet } from "@/lib/api/client";
import { ApiError } from "@/lib/api/errors";
import { cacheTags } from "@/lib/api/endpoints";
import { itemEnvelope, listEnvelope } from "@/lib/api/schemas";
import type { ContentSource } from "./repository";
import { projectSchema, serviceSchema, technologySchema } from "./schema";

/**
 * Content source backed by the Laravel CMS (`backend/`, routes/api.php, `/api/v1`). It returns raw
 * records; `createContent` in repository.ts then validates the lists with the canonical schemas,
 * checks the relationships and applies the visibility rule, exactly as for the fixtures.
 *
 * Failure behaviour (docs/M5-CMS-HANDOFF.md section 9):
 *  - API unreachable, slow or answering with an error: this throws. Next's tagged fetch cache keeps
 *    serving the last good response for up to the revalidate window, so a short outage is invisible;
 *    with no cache the page shows the error state. Fixtures are NEVER used as a silent fallback.
 *  - One malformed record: it is dropped and logged, and the rest are served, so a single bad entry
 *    in the CMS cannot take the whole site down. `strict` turns that into an error (CI, previews).
 */
const PER_PAGE = 50;
/** A runaway or looping API cannot make us fetch forever: 50 x 20 = 1000 records is far above need. */
const MAX_PAGES = 20;

type Get = typeof apiGet;

export type ApiSourceOptions = {
  get?: Get;
  /** Throw on an invalid record instead of dropping it. */
  strict?: boolean;
  log?: (message: string) => void;
};

async function fetchAll(get: Get, path: string, tags: string[]): Promise<unknown[]> {
  const items: unknown[] = [];
  for (let page = 1; page <= MAX_PAGES; page++) {
    const response = await get(path, listEnvelope(z.unknown()), {
      tags,
      query: { page, per_page: PER_PAGE },
    });
    items.push(...response.data);
    if (response.data.length === 0 || items.length >= response.meta.total) return items;
  }
  throw new ApiError("invalid-response", `API returned more than ${MAX_PAGES} pages of ${path}.`);
}

function keepValid(
  raw: unknown[],
  schema: z.ZodType,
  what: string,
  { strict, log }: { strict: boolean; log: (message: string) => void },
): unknown[] {
  const valid: unknown[] = [];
  for (const record of raw) {
    const result = schema.safeParse(record);
    if (result.success) {
      valid.push(record);
      continue;
    }
    const slug = (record as { slug?: unknown } | null)?.slug;
    const message = `[content] dropped invalid ${what} "${String(slug)}": ${z.prettifyError(result.error)}`;
    if (strict) throw new ApiError("invalid-response", message, { cause: result.error });
    log(message);
  }
  return valid;
}

type Ref = { id: string };

/**
 * Removes references to records that were dropped as invalid, so one bad record cannot break the
 * relationship check for every record that pointed at it.
 */
function prune(
  services: Record<string, unknown>[],
  projects: Record<string, unknown>[],
  technologies: Record<string, unknown>[],
) {
  const serviceSlugs = new Set(services.map((s) => String(s.slug)));
  const techIds = new Set(technologies.map((t) => String(t.id)));
  const refs = (list: unknown) =>
    (Array.isArray(list) ? list : []).filter((t: Ref) => techIds.has(t.id));
  const slugs = (list: unknown, self?: string) =>
    (Array.isArray(list) ? list : []).filter((s) => serviceSlugs.has(s) && s !== self);

  return {
    services: services.map((s) => ({
      ...s,
      technologies: refs(s.technologies),
      relatedServices: slugs(s.relatedServices, String(s.slug)),
    })),
    projects: projects.map((p) => ({
      ...p,
      services: slugs(p.services),
      technologies: refs(p.technologies),
    })),
    technologies,
  };
}

export function createApiSource(options: ApiSourceOptions = {}): ContentSource {
  const get = options.get ?? apiGet;
  const check = { strict: options.strict ?? false, log: options.log ?? console.error };

  const load = async () => {
    const [rawServices, rawProjects, rawTech] = await Promise.all([
      fetchAll(get, "/services", [cacheTags.services, cacheTags.sitemap]),
      fetchAll(get, "/projects", [cacheTags.projects, cacheTags.sitemap]),
      // Technologies appear inside services and projects, so both tags refresh them.
      get("/technologies", itemEnvelope(z.array(z.unknown())), {
        tags: [cacheTags.services, cacheTags.projects],
      }).then((r) => r.data),
    ]);
    return prune(
      keepValid(rawServices, serviceSchema, "service", check) as Record<string, unknown>[],
      keepValid(rawProjects, projectSchema, "project", check) as Record<string, unknown>[],
      keepValid(rawTech, technologySchema, "technology", check) as Record<string, unknown>[],
    );
  };
  // One load per source instance (the repository builds one instance per request).
  let loaded: ReturnType<typeof load> | undefined;
  const data = () => (loaded ??= load());

  return {
    services: async () => (await data()).services,
    projects: async () => (await data()).projects,
    technologies: async () => (await data()).technologies,
  };
}
