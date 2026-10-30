import "server-only";
import type { Metadata } from "next";
import { site } from "@/config/site";
import { getBrand } from "@/lib/brand";
import { getEnv } from "@/lib/env";
import { pageRobots } from "./indexing";
import { absoluteUrl } from "./urls";

export type PageSeo = {
  /** Page title without the brand suffix; the root layout template appends " | NexxBuild". */
  title?: string;
  description?: string;
  /** Path of this page, e.g. "/contact". Used for the canonical and og:url. */
  path: string;
  /** Social image path. Defaults to the brand Open Graph image. */
  image?: { path: string; width: number; height: number; alt: string };
  /** Set false for pages that must not be indexed (thank-you, previews, forms). */
  indexable?: boolean;
};

/**
 * One function builds every page's metadata, so titles, canonicals, Open Graph, Twitter and robots
 * cannot drift apart. Later, `title`, `description`, `image` and `indexable` come from the Laravel
 * `seo_meta` record (docs/CMS-SEO-REQUIREMENTS.md) via the same signature.
 */
export async function buildMetadata(seo: PageSeo): Promise<Metadata> {
  const env = getEnv();
  const canonical = absoluteUrl(env.SITE_URL, seo.path);
  const description = seo.description ?? site.description;
  const image = seo.image ?? (await getBrand()).ogImage;
  // Pictures from the media library are already absolute; only the website's own paths get the origin.
  const imageUrl = image.path.startsWith("https://") ? image.path : absoluteUrl(env.SITE_URL, image.path);
  const title = seo.title ?? `${site.name}: ${site.tagline}`;
  const robots = pageRobots(env.APP_ENV, seo.indexable ?? true);

  return {
    title: seo.title ?? { absolute: title },
    description,
    alternates: { canonical },
    robots,
    openGraph: {
      type: "website",
      siteName: site.name,
      locale: "en",
      url: canonical,
      title,
      description,
      images: [{ url: imageUrl, width: image.width, height: image.height, alt: image.alt }],
    },
    twitter: {
      card: "summary_large_image",
      title,
      description,
      images: [imageUrl],
    },
  };
}
