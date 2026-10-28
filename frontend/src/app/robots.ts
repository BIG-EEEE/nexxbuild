import type { MetadataRoute } from "next";
import { getEnv } from "@/lib/env";
import { isIndexableEnvironment } from "@/lib/seo/indexing";
import { absoluteUrl } from "@/lib/seo/urls";

/**
 * Production allows crawling and advertises the sitemap. Development and staging disallow
 * everything. robots.txt is a request, not access control: staging must also sit behind HTTP auth
 * (docs/M2-VPS-READINESS.md).
 */
export default function robots(): MetadataRoute.Robots {
  const env = getEnv();
  if (!isIndexableEnvironment(env.APP_ENV)) {
    return { rules: [{ userAgent: "*", disallow: "/" }] };
  }
  return {
    rules: [{ userAgent: "*", allow: "/", disallow: ["/api/"] }],
    sitemap: absoluteUrl(env.SITE_URL, "/sitemap.xml"),
  };
}
