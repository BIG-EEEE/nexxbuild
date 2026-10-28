import type { MetadataRoute } from "next";
import { sitemapRoutes } from "@/config/routes";
import { getEnv } from "@/lib/env";
import { isIndexableEnvironment } from "@/lib/seo/indexing";
import { absoluteUrl } from "@/lib/seo/urls";

/**
 * Only routes that exist and are indexable (config/routes.ts). Empty outside production, so a
 * staging site never advertises URLs. No invented project or article URLs: M5 adds a second source
 * (`api.sitemap()`) for CMS-published paths. `lastModified` is omitted until a real date exists.
 */
export default function sitemap(): MetadataRoute.Sitemap {
  const env = getEnv();
  if (!isIndexableEnvironment(env.APP_ENV)) return [];
  return sitemapRoutes().map((route) => ({
    url: absoluteUrl(env.SITE_URL, route.path),
    changeFrequency: route.changeFrequency,
    priority: route.priority,
  }));
}
