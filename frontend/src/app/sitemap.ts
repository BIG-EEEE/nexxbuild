import type { MetadataRoute } from "next";
import { sitemapRoutes } from "@/config/routes";
import { content } from "@/lib/content/repository";
import { getEnv } from "@/lib/env";
import { isIndexableEnvironment } from "@/lib/seo/indexing";
import { absoluteUrl } from "@/lib/seo/urls";

/**
 * Routes that exist and are indexable (config/routes.ts) plus the visible service and project pages
 * from the content layer. Empty outside production, so a staging site never advertises URLs. From
 * M5 the content layer is fed by `api.sitemap()`. `lastModified` is omitted until a real date exists.
 */
export default async function sitemap(): Promise<MetadataRoute.Sitemap> {
  const env = getEnv();
  if (!isIndexableEnvironment(env.APP_ENV)) return [];
  const hasProjects = (await content().getProjects()).length > 0;
  const staticEntries = sitemapRoutes()
    .filter((route) => route.requiresContent !== "projects" || hasProjects)
    .map((route) => ({
      url: absoluteUrl(env.SITE_URL, route.path),
      changeFrequency: route.changeFrequency,
      priority: route.priority,
    }));
  // Service and project pages come from the content layer, which returns visible records only.
  const contentEntries = (await content().getSitemapPaths()).map((path) => ({
    url: absoluteUrl(env.SITE_URL, path),
    changeFrequency: "monthly" as const,
    priority: 0.7,
  }));
  return [...staticEntries, ...contentEntries];
}
