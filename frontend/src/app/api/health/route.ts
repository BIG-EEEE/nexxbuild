import { NextResponse } from "next/server";

export const dynamic = "force-dynamic";

/** Liveness probe for Nginx/systemd/uptime checks. Reveals nothing about configuration. */
export function GET() {
  return NextResponse.json({ status: "ok" }, { headers: { "Cache-Control": "no-store" } });
}
