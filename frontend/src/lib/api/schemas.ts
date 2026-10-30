import { z } from "zod";

/**
 * Transport-level schemas for the Laravel public API (docs/API-CONTRACT.md): envelopes, pagination,
 * errors and the sitemap list. The shapes of services, projects and technologies are NOT modelled
 * here: `src/lib/content/schema.ts` is the single canonical content schema, and the API source
 * (`src/lib/content/api-source.ts`) validates every record against it. Keeping one definition means
 * a backend change fails loudly in one place instead of drifting between two copies.
 */
export const paginationMetaSchema = z.object({
  page: z.number().int().positive(),
  per_page: z.number().int().positive(),
  total: z.number().int().nonnegative(),
});

export const listEnvelope = <T extends z.ZodType>(item: T) =>
  z.object({ data: z.array(item), meta: paginationMetaSchema });

export const itemEnvelope = <T extends z.ZodType>(item: T) => z.object({ data: item });

export const sitemapEntrySchema = z.object({
  path: z.string(),
  lastmod: z.string().optional(),
});

/** A picture address from the CMS: an absolute https URL or a root-relative path. */
const assetUrl = z
  .string()
  .refine((v) => v.startsWith("/") || v.startsWith("https://"), "Asset URLs are root-relative or absolute https");

/** The part of GET /site that the website reads: the brand pictures. */
export const siteBrandSchema = z.object({
  logo: z
    .object({
      light: assetUrl.optional(),
      dark: assetUrl.optional(),
      mark: assetUrl.optional(),
      darkMark: assetUrl.optional(),
    })
    .optional(),
  favicon: assetUrl.optional(),
  seoDefaults: z
    .object({
      ogImage: assetUrl.optional(),
      ogImageWidth: z.number().int().positive().optional(),
      ogImageHeight: z.number().int().positive().optional(),
      ogImageAlt: z.string().min(1).optional(),
    })
    .optional(),
});

/** Error envelope: { message, errors?: { field: string[] } } (API-CONTRACT section 3). */
export const apiErrorSchema = z.object({
  message: z.string(),
  errors: z.record(z.string(), z.array(z.string())).optional(),
});

export type SiteBrand = z.infer<typeof siteBrandSchema>;
export type SitemapEntry = z.infer<typeof sitemapEntrySchema>;
export type PaginationMeta = z.infer<typeof paginationMetaSchema>;
