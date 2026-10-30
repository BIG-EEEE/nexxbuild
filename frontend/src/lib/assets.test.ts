import { afterEach, describe, expect, it, vi } from "vitest";

async function load(base?: string) {
  vi.resetModules();
  if (base === undefined) vi.stubEnv("NEXT_PUBLIC_MEDIA_BASE", "");
  else vi.stubEnv("NEXT_PUBLIC_MEDIA_BASE", base);
  return import("./assets");
}

afterEach(() => vi.unstubAllEnvs());

describe("mediaAsset", () => {
  it("keeps the website's own path when no media origin is configured", async () => {
    const { mediaAsset } = await load();
    expect(mediaAsset("/3d/icons/mail.webp")).toBe("/3d/icons/mail.webp");
  });

  it("maps website paths into the media library on the configured origin", async () => {
    const { mediaAsset } = await load("https://admin.example.org/");
    expect(mediaAsset("/3d/icons/mail.webp")).toBe("https://admin.example.org/storage/media/3d/mail.webp");
    expect(mediaAsset("/tech/php.svg")).toBe("https://admin.example.org/storage/media/tech/php.svg");
    expect(mediaAsset("/brand/favicon.svg")).toBe("https://admin.example.org/storage/media/brand/favicon.svg");
  });

  it("leaves absolute URLs and unknown paths alone", async () => {
    const { mediaAsset } = await load("https://admin.example.org");
    expect(mediaAsset("https://admin.example.org/storage/media/3d/x.webp")).toBe(
      "https://admin.example.org/storage/media/3d/x.webp",
    );
    expect(mediaAsset("/other/x.png")).toBe("/other/x.png");
  });
});

describe("isAssetUrl", () => {
  it("accepts https and root-relative addresses only", async () => {
    const { isAssetUrl } = await load();
    expect(isAssetUrl("/a.png")).toBe(true);
    expect(isAssetUrl("https://x.org/a.png")).toBe(true);
    expect(isAssetUrl("computer")).toBe(false);
    expect(isAssetUrl("http://x.org/a.png")).toBe(false);
  });
});
