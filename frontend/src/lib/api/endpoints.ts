import "server-only";
import { apiGet } from "./client";
import { itemEnvelope, siteBrandSchema, sitemapEntrySchema } from "./schemas";

/**
 * Cache tags shared with the revalidate route (src/app/api/revalidate/route.ts) and sent by the
 * Laravel CMS when content changes (backend app/Support/Publishing/FrontendRevalidator.php).
 */
export const cacheTags = {
  services: "services",
  projects: "projects",
  sitemap: "sitemap",
  site: "site",
} as const;

/**
 * Readers that are not content lists. Services, projects and technologies are read through the API
 * content source (src/lib/content/api-source.ts), which validates them with the canonical content
 * schemas.
 */
export const api = {
  site: () => apiGet("/site", itemEnvelope(siteBrandSchema), { tags: [cacheTags.site] }),
  sitemap: () =>
    apiGet("/sitemap", itemEnvelope(sitemapEntrySchema.array()), { tags: [cacheTags.sitemap] }),
};
