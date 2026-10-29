import "server-only";
import { z } from "zod";

/** Treat empty strings (as left in .env files) as "not set". */
const optional = <T extends z.ZodType>(schema: T) =>
  z.preprocess((v) => (v === "" ? undefined : v), schema.optional());

const schema = z.object({
  APP_ENV: z.enum(["development", "staging", "production"]).default("development"),
  SITE_URL: z.url().default("http://localhost:3000"),
  API_BASE_URL: optional(z.url()),
  API_TIMEOUT_MS: z.coerce.number().int().min(500).max(60_000).default(8000),
  REVALIDATE_SECRET: optional(z.string().min(16)),
  SHOW_DEV_FIXTURES: z
    .enum(["true", "false"])
    .default("false")
    .transform((v) => v === "true"),
  /**
   * Show portfolio and service records that are complete but still waiting for the owner's approval
   * (status "review"). Honoured only when APP_ENV is not production (src/lib/content/visibility.ts).
   */
  CONTENT_PREVIEW: z
    .enum(["true", "false"])
    .default("false")
    .transform((v) => v === "true"),
  /**
   * Where services, projects and technologies come from. "fixtures" (default) is the content that
   * ships in src/content; "api" reads the Laravel CMS at API_BASE_URL. Switching is explicit: with
   * "api" and no API_BASE_URL the site errors loudly instead of quietly showing fixtures.
   */
  CONTENT_SOURCE: z.enum(["fixtures", "api"]).default("fixtures"),
});

export type Env = z.infer<typeof schema>;

let cached: Env | undefined;

/**
 * Validated, server-only environment. Importing this from a Client Component fails the build
 * (`server-only`), which keeps API_BASE_URL and REVALIDATE_SECRET out of the browser bundle.
 */
export function getEnv(): Env {
  if (cached) return cached;
  const parsed = schema.safeParse(process.env);
  if (!parsed.success) {
    throw new Error(`Invalid environment configuration: ${z.prettifyError(parsed.error)}`);
  }
  const env = parsed.data;
  cached = { ...env, SITE_URL: env.SITE_URL.replace(/\/+$/, "") };
  return cached;
}
