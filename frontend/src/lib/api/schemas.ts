import { z } from "zod";

/**
 * Response schemas for the PROPOSED public API (docs/API-CONTRACT.md section 2). The endpoints do
 * not exist yet (M5). Every response is validated, so a backend change fails loudly instead of
 * rendering wrong content. Fields are an allow-list: nothing private is ever modelled here.
 */
export const mediaSchema = z.object({
  url: z.url(),
  width: z.number().int().positive(),
  height: z.number().int().positive(),
  alt: z.string(),
});

export const seoSchema = z.object({
  title: z.string().nullable().optional(),
  description: z.string().nullable().optional(),
  canonical_url: z.url().nullable().optional(),
  robots: z.string().nullable().optional(),
  og_image: mediaSchema.nullable().optional(),
});

export const paginationMetaSchema = z.object({
  page: z.number().int().positive(),
  per_page: z.number().int().positive(),
  total: z.number().int().nonnegative(),
});

export const listEnvelope = <T extends z.ZodType>(item: T) =>
  z.object({ data: z.array(item), meta: paginationMetaSchema });

export const itemEnvelope = <T extends z.ZodType>(item: T) => z.object({ data: item });

export const serviceSummarySchema = z.object({
  slug: z.string(),
  name: z.string(),
  summary: z.string(),
  seo: seoSchema.optional(),
  updated_at: z.string().optional(),
});

export const projectSummarySchema = z.object({
  slug: z.string(),
  name: z.string(),
  category: z.string(),
  summary: z.string(),
  cover: mediaSchema.nullable(),
  seo: seoSchema.optional(),
  published_at: z.string(),
  updated_at: z.string().optional(),
});

export const sitemapEntrySchema = z.object({
  path: z.string(),
  lastmod: z.string().optional(),
});

/** Error envelope: { message, errors?: { field: string[] } } (API-CONTRACT section 3). */
export const apiErrorSchema = z.object({
  message: z.string(),
  errors: z.record(z.string(), z.array(z.string())).optional(),
});

export type ServiceSummary = z.infer<typeof serviceSummarySchema>;
export type ProjectSummary = z.infer<typeof projectSummarySchema>;
export type SitemapEntry = z.infer<typeof sitemapEntrySchema>;
export type PaginationMeta = z.infer<typeof paginationMetaSchema>;
