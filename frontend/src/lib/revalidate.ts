import { createHmac, timingSafeEqual } from "node:crypto";
import { z } from "zod";

/** Allowed cache tags, mirrored from src/lib/api/endpoints.ts (kept dependency-free for tests). */
export const REVALIDATE_TAGS = ["services", "projects", "sitemap", "site"] as const;

export const revalidateBodySchema = z.object({
  tags: z.array(z.enum(REVALIDATE_TAGS)).min(1).max(REVALIDATE_TAGS.length),
  /** Unix seconds. Requests older than the tolerance are rejected to limit replay. */
  timestamp: z.number().int(),
});

export function signBody(rawBody: string, secret: string): string {
  return createHmac("sha256", secret).update(rawBody).digest("hex");
}

export function verifySignature(
  rawBody: string,
  signature: string | null,
  secret: string,
): boolean {
  if (!signature) return false;
  const expected = Buffer.from(signBody(rawBody, secret), "hex");
  let given: Buffer;
  try {
    given = Buffer.from(signature, "hex");
  } catch {
    return false;
  }
  return given.length === expected.length && timingSafeEqual(given, expected);
}

export function isFresh(
  timestamp: number,
  nowSeconds = Math.floor(Date.now() / 1000),
  toleranceSeconds = 300,
) {
  return Math.abs(nowSeconds - timestamp) <= toleranceSeconds;
}
