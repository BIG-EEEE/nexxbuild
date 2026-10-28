import { revalidateTag } from "next/cache";
import { NextResponse } from "next/server";
import { getEnv } from "@/lib/env";
import { isFresh, revalidateBodySchema, verifySignature } from "@/lib/revalidate";

export const dynamic = "force-dynamic";

/**
 * Called by the Laravel instance on publish (M5): POST with header `x-nexxbuild-signature`
 * (hex HMAC-SHA256 of the raw body, key REVALIDATE_SECRET) and body { tags, timestamp }.
 * Disabled (503) until the secret is configured. Responses never echo input or secrets.
 */
export async function POST(request: Request) {
  const { REVALIDATE_SECRET } = getEnv();
  if (!REVALIDATE_SECRET) {
    return NextResponse.json({ message: "Revalidation is not configured." }, { status: 503 });
  }

  const raw = await request.text();
  if (!verifySignature(raw, request.headers.get("x-nexxbuild-signature"), REVALIDATE_SECRET)) {
    return NextResponse.json({ message: "Invalid signature." }, { status: 401 });
  }

  let json: unknown;
  try {
    json = JSON.parse(raw);
  } catch {
    return NextResponse.json({ message: "Invalid JSON." }, { status: 400 });
  }
  const body = revalidateBodySchema.safeParse(json);
  if (!body.success || !isFresh(body.data.timestamp)) {
    return NextResponse.json({ message: "Invalid or expired request." }, { status: 400 });
  }

  for (const tag of body.data.tags) revalidateTag(tag, "max");
  return NextResponse.json({ revalidated: body.data.tags });
}
