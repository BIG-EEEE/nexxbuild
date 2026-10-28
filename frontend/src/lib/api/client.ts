import "server-only";
import type { z } from "zod";
import { getEnv } from "@/lib/env";
import { ApiError } from "./errors";
import { apiErrorSchema } from "./schemas";

export type FetchOptions = {
  /** Seconds before Next's cache revalidates. Default 600 = the 10-minute fallback in ARCHITECTURE.md. */
  revalidate?: number | false;
  /** Cache tags for on-demand revalidation by the signed POST /api/revalidate hook. */
  tags?: string[];
  query?: Record<string, string | number | boolean | undefined>;
  signal?: AbortSignal;
};

function buildUrl(base: string, path: string, query?: FetchOptions["query"]) {
  const url = new URL(`/api/public${path.startsWith("/") ? path : `/${path}`}`, base);
  for (const [k, v] of Object.entries(query ?? {})) {
    if (v !== undefined) url.searchParams.set(k, String(v));
  }
  return url;
}

/**
 * GET a public Laravel endpoint on the server, with a timeout, tagged caching and Zod validation.
 * Runs only on the server: API_BASE_URL never reaches the browser, and no credentials are sent
 * (the public API is anonymous and read-only by contract).
 */
export async function apiGet<S extends z.ZodType>(
  path: string,
  schema: S,
  options: FetchOptions = {},
): Promise<z.infer<S>> {
  const env = getEnv();
  if (!env.API_BASE_URL) {
    throw new ApiError(
      "not-configured",
      "API_BASE_URL is not set; the CMS API is not available yet.",
    );
  }

  const timeout = AbortSignal.timeout(env.API_TIMEOUT_MS);
  const signal = options.signal ? AbortSignal.any([options.signal, timeout]) : timeout;

  let response: Response;
  try {
    response = await fetch(buildUrl(env.API_BASE_URL, path, options.query), {
      headers: { Accept: "application/json" },
      credentials: "omit",
      signal,
      next: { revalidate: options.revalidate ?? 600, tags: options.tags },
    });
  } catch (cause) {
    if (timeout.aborted) {
      throw new ApiError("timeout", `API request timed out after ${env.API_TIMEOUT_MS}ms.`, {
        cause,
      });
    }
    throw new ApiError("network", "API request failed before a response was received.", { cause });
  }

  if (!response.ok) {
    const body = apiErrorSchema.safeParse(await response.json().catch(() => null));
    throw new ApiError(
      "http",
      body.success ? body.data.message : `API returned ${response.status}.`,
      {
        status: response.status,
        fieldErrors: body.success ? body.data.errors : undefined,
      },
    );
  }

  const parsed = schema.safeParse(await response.json().catch(() => null));
  if (!parsed.success) {
    throw new ApiError("invalid-response", "API response did not match the expected shape.", {
      cause: parsed.error,
    });
  }
  return parsed.data;
}
