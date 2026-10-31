import "server-only";
import { cache } from "react";
import { site } from "@/config/site";
import { api } from "@/lib/api/endpoints";
import { getEnv } from "@/lib/env";

import type { BrandLogo } from "@/lib/brand-types";

export type { BrandLogo };
export type OgImage = { path: string; width: number; height: number; alt: string };
export type Brand = { logo: BrandLogo; favicon: string; ogImage: OgImage };

const defaults: Brand = {
  logo: { ...site.logo },
  favicon: "/brand/favicon.svg",
  ogImage: {
    path: "/og/og-image-1200x630.png",
    width: 1200,
    height: 630,
    alt: `${site.name}: ${site.tagline}`,
  },
};

/**
 * The brand pictures from the CMS site settings (admin: Settings), so they are changed in the admin
 * and the website only displays them. Anything missing or unreachable falls back to the pictures that
 * ship with the website: a CMS outage or an empty field never leaves the header without a logo.
 */
export const getBrand = cache(async (): Promise<Brand> => {
  const env = getEnv();
  if (env.CONTENT_SOURCE !== "api" || !env.API_BASE_URL) return defaults;

  try {
    const { data } = await api.site();
    return {
      logo: {
        compactLight: data.logo?.light ?? defaults.logo.compactLight,
        compactDark: data.logo?.dark ?? defaults.logo.compactDark,
        markLight: data.logo?.mark ?? defaults.logo.markLight,
        markOnInk: data.logo?.darkMark ?? defaults.logo.markOnInk,
      },
      favicon: data.favicon ?? defaults.favicon,
      ogImage: data.seoDefaults?.ogImage
        ? {
            path: data.seoDefaults.ogImage,
            width: data.seoDefaults.ogImageWidth ?? defaults.ogImage.width,
            height: data.seoDefaults.ogImageHeight ?? defaults.ogImage.height,
            alt: data.seoDefaults.ogImageAlt ?? defaults.ogImage.alt,
          }
        : defaults.ogImage,
    };
  } catch (error) {
    console.error("brand: using the built-in pictures because the CMS site settings were unavailable", error);
    return defaults;
  }
});
