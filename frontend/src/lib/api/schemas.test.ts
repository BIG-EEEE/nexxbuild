import { describe, expect, it } from "vitest";
import { siteBrandSchema } from "./schemas";

describe("siteBrandSchema", () => {
  it("accepts library URLs and root-relative paths, and every field is optional", () => {
    expect(siteBrandSchema.safeParse({}).success).toBe(true);
    expect(
      siteBrandSchema.safeParse({
        logo: { light: "https://admin.nexxbuild.org/storage/media/brand/a.svg", mark: "/brand/m.svg" },
        favicon: "https://admin.nexxbuild.org/storage/media/brand/favicon.svg",
      }).success,
    ).toBe(true);
  });

  it("rejects an address that is neither https nor root-relative", () => {
    expect(siteBrandSchema.safeParse({ logo: { light: "http://example.org/a.svg" } }).success).toBe(false);
    expect(siteBrandSchema.safeParse({ favicon: "javascript:alert(1)" }).success).toBe(false);
  });

  it("ignores other fields of the site payload", () => {
    const parsed = siteBrandSchema.parse({ name: "NexxBuild", contact: { email: "x@y.z" }, favicon: "/f.svg" });
    expect(parsed).toEqual({ favicon: "/f.svg" });
  });
});
