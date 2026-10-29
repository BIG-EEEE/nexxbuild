import type { AppEnv } from "@/lib/seo/indexing";
import type { PublicationStatus } from "./schema";

export type Visibility = {
  appEnv: AppEnv;
  /** CONTENT_PREVIEW: show records waiting for approval. Ignored in production. */
  preview: boolean;
};

/**
 * The single rule that decides whether a record may be shown, linked, listed or put in a sitemap.
 * published: always. review: only in a non-production preview, so the owner can inspect pages that
 * are waiting for client permission without anything leaking to search or visitors. draft: never.
 */
export function isVisible(status: PublicationStatus, { appEnv, preview }: Visibility): boolean {
  if (status === "published") return true;
  if (status === "review") return preview && appEnv !== "production";
  return false;
}

export function visibleOnly<T extends { status: PublicationStatus }>(
  records: readonly T[],
  visibility: Visibility,
): T[] {
  return records.filter((r) => isVisible(r.status, visibility));
}

/** A record shown only because preview is on. Pages label it so nobody mistakes it for public content. */
export function isPreviewOnly(status: PublicationStatus): boolean {
  return status !== "published";
}
