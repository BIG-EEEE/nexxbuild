import { afterEach, beforeEach, describe, expect, it, vi } from "vitest";
import { z } from "zod";

const schema = z.object({ data: z.object({ name: z.string() }) });

async function load(env: Record<string, string>) {
  vi.resetModules();
  for (const k of ["API_BASE_URL", "API_TIMEOUT_MS", "SITE_URL", "APP_ENV"]) delete process.env[k];
  Object.assign(process.env, env);
  return import("./client");
}

describe("apiGet", () => {
  beforeEach(() => vi.stubGlobal("fetch", vi.fn()));
  afterEach(() => vi.unstubAllGlobals());

  it("fails clearly when the API is not configured", async () => {
    const { apiGet } = await load({});
    await expect(apiGet("/services", schema)).rejects.toMatchObject({ kind: "not-configured" });
    expect(fetch).not.toHaveBeenCalled();
  });

  it("requests the public namespace anonymously and returns validated data", async () => {
    const { apiGet } = await load({ API_BASE_URL: "https://cms.example.test" });
    vi.mocked(fetch).mockResolvedValue(Response.json({ data: { name: "ok" } }));
    await expect(apiGet("/services", schema, { query: { page: 2 } })).resolves.toEqual({
      data: { name: "ok" },
    });
    const [url, init] = vi.mocked(fetch).mock.calls[0]!;
    expect(String(url)).toBe("https://cms.example.test/api/public/services?page=2");
    expect(init).toMatchObject({ credentials: "omit" });
  });

  it("maps an HTTP error envelope to a typed error", async () => {
    const { apiGet } = await load({ API_BASE_URL: "https://cms.example.test" });
    vi.mocked(fetch).mockResolvedValue(
      Response.json({ message: "Not found", errors: { slug: ["unknown"] } }, { status: 404 }),
    );
    await expect(apiGet("/services/x", schema)).rejects.toMatchObject({
      kind: "http",
      status: 404,
      isNotFound: true,
      fieldErrors: { slug: ["unknown"] },
    });
  });

  it("rejects responses that do not match the schema", async () => {
    const { apiGet } = await load({ API_BASE_URL: "https://cms.example.test" });
    vi.mocked(fetch).mockResolvedValue(Response.json({ data: { name: 42 } }));
    await expect(apiGet("/services", schema)).rejects.toMatchObject({ kind: "invalid-response" });
  });

  it("reports network failures", async () => {
    const { apiGet } = await load({ API_BASE_URL: "https://cms.example.test" });
    vi.mocked(fetch).mockRejectedValue(new TypeError("fetch failed"));
    await expect(apiGet("/services", schema)).rejects.toMatchObject({ kind: "network" });
  });
});
