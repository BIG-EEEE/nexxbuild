import { NextResponse } from "next/server";
import { getEnv } from "@/lib/env";

export const dynamic = "force-dynamic";

/**
 * Proxies the contact form (ContactFormPreview) to the real Laravel Form
 * Builder endpoint (`POST {API_BASE_URL}/forms/contact/submit`, M17/M6).
 * A server-side proxy, not a direct browser POST to the admin origin,
 * because:
 *   - API_BASE_URL is server-only (src/lib/env.ts) and must not reach
 *     the browser bundle;
 *   - the admin app's own CSRF exemption for `forms/*` only applies when
 *     it is deployed headless (bootstrap/app.php on the backend) — a
 *     same-origin request from this route handler's server runtime
 *     sidesteps the browser-CORS question entirely.
 * Laravel answers success with a redirect (its controller always calls
 * `back()`) and a validation failure with 422 JSON, because this request
 * sends `Accept: application/json` — no Laravel session ever exists
 * here, so only the status code is meaningful, never any flashed data.
 */
export async function POST(request: Request) {
  const { API_BASE_URL } = getEnv();
  if (!API_BASE_URL) {
    return NextResponse.json(
      { message: "The contact form is not configured yet." },
      { status: 503 },
    );
  }

  const incoming = await request.formData();

  let response: Response;
  try {
    response = await fetch(new URL("/forms/contact/submit", API_BASE_URL), {
      method: "POST",
      body: incoming,
      headers: { Accept: "application/json" },
      // Laravel's controller always redirects (`back()`) on success; we
      // only care about the status code, never where it points, and
      // Node's fetch keeps the real 3xx status under "manual" instead of
      // silently following it into an unrelated final response.
      redirect: "manual",
      signal: AbortSignal.timeout(10_000),
    });
  } catch {
    return NextResponse.json(
      { message: "We couldn't reach the server. Please try again." },
      { status: 502 },
    );
  }

  if (response.status >= 300 && response.status < 400) {
    return NextResponse.json({ success: true });
  }

  if (response.status === 422) {
    const body = await response.json().catch(() => null);
    return NextResponse.json(
      { message: body?.message ?? "Please check the form and try again.", errors: body?.errors ?? {} },
      { status: 422 },
    );
  }

  return NextResponse.json(
    { message: "Something went wrong sending your message. Please try again." },
    { status: 502 },
  );
}
