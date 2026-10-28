import "server-only";
import { apiGet } from "./client";
import {
  itemEnvelope,
  listEnvelope,
  projectSummarySchema,
  serviceSummarySchema,
  sitemapEntrySchema,
} from "./schemas";

/** Cache tags shared with the revalidate route (src/app/api/revalidate/route.ts). */
export const cacheTags = {
  services: "services",
  projects: "projects",
  sitemap: "sitemap",
} as const;

/** Typed readers for the proposed API. None of these are called by a page in M2. */
export const api = {
  services: (page = 1) =>
    apiGet("/services", listEnvelope(serviceSummarySchema), {
      tags: [cacheTags.services],
      query: { page, per_page: 50 },
    }),
  service: (slug: string) =>
    apiGet(`/services/${encodeURIComponent(slug)}`, itemEnvelope(serviceSummarySchema), {
      tags: [cacheTags.services],
    }),
  projects: (page = 1) =>
    apiGet("/projects", listEnvelope(projectSummarySchema), {
      tags: [cacheTags.projects],
      query: { page, per_page: 50 },
    }),
  sitemap: () =>
    apiGet("/sitemap", itemEnvelope(sitemapEntrySchema.array()), { tags: [cacheTags.sitemap] }),
};
