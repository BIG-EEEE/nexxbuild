import { z } from "zod";

/**
 * Content model for services and projects (M4). Shapes follow the PROPOSED public API in
 * docs/API-CONTRACT.md and the Laravel models in docs/CONTENT-MODEL.md, so the fixtures used today
 * and the CMS response used from M5 are validated by the same schemas at one boundary
 * (src/lib/content/repository.ts). Components receive only these inferred types.
 *
 * Rules carried from the project docs: allow-listed public fields only (no budgets, client ids or
 * internal notes), absolute or root-relative media URLs with width, height and alt, and no
 * invented outcomes (every outcome field is optional and absent until verified).
 */

/** Lowercase, hyphenated, no trailing slash: docs/SITEMAP.md. */
export const slugSchema = z
  .string()
  .min(1)
  .max(80)
  .regex(/^[a-z0-9]+(?:-[a-z0-9]+)*$/, "Slugs are lowercase words joined by hyphens");

/**
 * published = public. review = complete but waiting for the owner's approval (client permission,
 * attribution): visible only in non-production previews. draft = never public.
 * Laravel mapping: Service.status, and Project.is_public + published_at (docs/CONTENT-MODEL.md).
 */
export const publicationStatusSchema = z.enum(["published", "review", "draft"]);

const mediaUrl = z
  .string()
  .min(1)
  .refine(
    (v) => v.startsWith("/") || /^https:\/\//.test(v),
    "Media URLs are root-relative or absolute https",
  );

export const mediaSchema = z.object({
  url: mediaUrl,
  width: z.number().int().positive(),
  height: z.number().int().positive(),
  alt: z.string().min(1, "Every image needs alt text"),
});

export const seoSchema = z.object({
  title: z.string().min(1).max(70),
  description: z.string().min(50).max(170),
  /** Falls back to the brand Open Graph image when absent. */
  image: mediaSchema.optional(),
});

const ctaSchema = z.object({ label: z.string().min(1), href: z.string().min(1) });

export const faqSchema = z.object({ question: z.string().min(1), answer: z.string().min(1) });

export const titledTextSchema = z.object({
  title: z.string().min(1),
  description: z.string().min(1),
});

/** A technology reference. `label` carries a version or qualifier, e.g. "Laravel 13". */
export const technologyRefSchema = z.object({
  id: slugSchema,
  label: z.string().min(1).optional(),
});

/** Catalogue entry. `logo` is an official coloured logo; entries without one render as text. */
export const technologySchema = z.object({
  id: slugSchema,
  name: z.string().min(1),
  logo: z.string().startsWith("/").optional(),
});

/* ------------------------------ services ------------------------------ */

export const serviceSummarySchema = z.object({
  slug: slugSchema,
  name: z.string().min(1),
  /** primary = a product we build; supporting = a capability that usually accompanies one. */
  tier: z.enum(["primary", "supporting"]),
  order: z.number().int().nonnegative(),
  summary: z.string().min(1),
  /** Root-relative path of the service's 3D icon (3dicons, CC0). Optional: a card renders without it. */
  icon: z.string().startsWith("/").optional(),
  status: publicationStatusSchema,
});

export const serviceSchema = serviceSummarySchema.extend({
  headline: z.string().min(1),
  intro: z.array(z.string().min(1)).min(1),
  /** Business problems addressed, in the visitor's words. */
  problems: z.array(z.string().min(1)).default([]),
  deliverables: z.array(titledTextSchema).min(1),
  technologies: z.array(technologyRefSchema).default([]),
  /** Overrides the shared engagement steps when a service genuinely differs. */
  process: z.array(titledTextSchema).optional(),
  faqs: z.array(faqSchema).default([]),
  /** Editorial neighbours. Project relationships are derived from projects, never stored here. */
  relatedServices: z.array(slugSchema).default([]),
  cta: ctaSchema.optional(),
  seo: seoSchema,
});

/* ------------------------------ projects ------------------------------ */

export const projectSummarySchema = z.object({
  slug: slugSchema,
  name: z.string().min(1),
  category: z.string().min(1),
  summary: z.string().min(1),
  cover: mediaSchema.nullable(),
  /** Slugs of the services this project actually evidences. The single source of the relationship. */
  services: z.array(slugSchema).default([]),
  order: z.number().int().nonnegative(),
  status: publicationStatusSchema,
});

export const projectScreenshotSchema = z.object({
  media: mediaSchema,
  caption: z.string().min(1).optional(),
});

export const projectSchema = projectSummarySchema.extend({
  /** What the product is, in plain words. Only facts the owner has verified. */
  context: z.array(z.string().min(1)).default([]),
  /** What was built: concrete parts of the delivered product. */
  work: z.array(titledTextSchema).default([]),
  /** How it works and why it is built the way it is, from the product itself. */
  solution: z.array(z.string().min(1)).default([]),
  technologies: z.array(technologyRefSchema).default([]),
  screenshots: z.array(projectScreenshotSchema).default([]),
  /** Absent until the owner approves a public link. */
  externalUrl: z.url().optional(),
  /** Verified outcomes only. Empty until a real figure with a source and permission exists. */
  outcomes: z.array(z.string().min(1)).default([]),
  seo: seoSchema,
});

/* -------------------------------- shared ------------------------------- */

export type PublicationStatus = z.infer<typeof publicationStatusSchema>;
export type Media = z.infer<typeof mediaSchema>;
export type Seo = z.infer<typeof seoSchema>;
export type Technology = z.infer<typeof technologySchema>;
export type TechnologyRef = z.infer<typeof technologyRefSchema>;
export type ServiceSummary = z.infer<typeof serviceSummarySchema>;
export type Service = z.infer<typeof serviceSchema>;
export type ProjectSummary = z.infer<typeof projectSummarySchema>;
export type Project = z.infer<typeof projectSchema>;

export const serviceListSchema = z.array(serviceSchema);
export const projectListSchema = z.array(projectSchema);
export const technologyListSchema = z.array(technologySchema);
