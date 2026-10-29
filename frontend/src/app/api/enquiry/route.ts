import { randomUUID } from "node:crypto";
import { appendFile, mkdir } from "node:fs/promises";
import path from "node:path";
import { NextResponse } from "next/server";

export const dynamic = "force-dynamic";
export const runtime = "nodejs";

/**
 * Contact-form intake. Validates, rejects bots, rate-limits per address, and appends one JSON line per
 * enquiry to ENQUIRIES_DIR/enquiries.jsonl (outside the release folder, so deploys never touch it).
 * Nothing is sent anywhere: reading the file is how the team sees enquiries until a mail or CRM
 * pipeline replaces this (docs/M5-CMS-HANDOFF.md). The log line carries no personal data.
 */

const MAX_BODY = 16_000;
const WINDOW_MS = 10 * 60 * 1000;
const MAX_PER_WINDOW = 5;
const hits = new Map<string, number[]>();

const NEEDS = new Set(["Website", "E-commerce", "Software", "Mobile app", "Automation", "Integration", "Not sure yet"]);

const text = (v: unknown, max: number) => (typeof v === "string" ? v.replace(/[\u0000-\u0008\u000B\u000C\u000E-\u001F]/g, "").trim().slice(0, max) : "");
const json = (status: number, body: Record<string, unknown>) =>
  NextResponse.json(body, { status, headers: { "Cache-Control": "no-store" } });

function limited(ip: string): boolean {
  const now = Date.now();
  const recent = (hits.get(ip) ?? []).filter((t) => now - t < WINDOW_MS);
  if (recent.length >= MAX_PER_WINDOW) {
    hits.set(ip, recent);
    return true;
  }
  recent.push(now);
  hits.set(ip, recent);
  if (hits.size > 5000) for (const [k, v] of hits) if (v.every((t) => now - t >= WINDOW_MS)) hits.delete(k);
  return false;
}

export async function POST(request: Request) {
  // Same-origin only: the form is served from this site.
  const origin = request.headers.get("origin");
  const site = process.env.SITE_URL ?? "https://nexxbuild.org";
  if (origin) {
    try {
      const o = new URL(origin).host;
      const allowed = new Set([new URL(site).host, request.headers.get("host") ?? ""]);
      if (!allowed.has(o)) return json(403, { ok: false, error: "forbidden" });
    } catch {
      return json(403, { ok: false, error: "forbidden" });
    }
  }
  if (!(request.headers.get("content-type") ?? "").includes("application/json")) return json(415, { ok: false, error: "unsupported" });

  const raw = await request.text();
  if (raw.length > MAX_BODY) return json(413, { ok: false, error: "too_large" });
  let body: Record<string, unknown>;
  try {
    body = JSON.parse(raw) as Record<string, unknown>;
  } catch {
    return json(400, { ok: false, error: "invalid" });
  }

  // Honeypot: real visitors never see this field. Pretend success so bots learn nothing.
  if (text(body.website, 200)) return json(200, { ok: true });

  const ip = (request.headers.get("x-forwarded-for") ?? "").split(",")[0]?.trim() || "unknown";
  if (limited(ip)) return json(429, { ok: false, error: "rate_limited" });

  const name = text(body.name, 120);
  const email = text(body.email, 200);
  const message = text(body.message, 4000);
  const company = text(body.company, 160);
  const need = NEEDS.has(text(body.need, 40)) ? text(body.need, 40) : "Not sure yet";
  if (!name || !/^\S+@\S+\.\S+$/.test(email) || message.length < 20) return json(422, { ok: false, error: "invalid" });

  const id = randomUUID();
  const dir = process.env.ENQUIRIES_DIR ?? path.join(process.cwd(), "data", "enquiries");
  try {
    await mkdir(dir, { recursive: true, mode: 0o700 });
    const line = JSON.stringify({ id, at: new Date().toISOString(), name, email, company, need, message, ip, ua: request.headers.get("user-agent")?.slice(0, 200) ?? "" });
    await appendFile(path.join(dir, "enquiries.jsonl"), line + "\n", { mode: 0o600 });
  } catch (error) {
    console.error("enquiry: could not store", id, error instanceof Error ? error.message : "unknown");
    return json(503, { ok: false, error: "unavailable" });
  }
  console.log("enquiry received", id);
  return json(200, { ok: true, id });
}

export function GET() {
  return json(405, { ok: false, error: "method_not_allowed" });
}
