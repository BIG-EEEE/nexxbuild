import { describe, expect, it } from "vitest";
import data from "./icons.json";
import { iconForTitle } from "./icon-for";

describe("icon set", () => {
  const names = Object.keys(data);

  it("has artwork for every icon", () => {
    expect(names.length).toBeGreaterThan(20);
    for (const name of names) {
      expect((data as Record<string, unknown[]>)[name]?.length ?? 0).toBeGreaterThan(0);
    }
  });

  it("maps titles to icons that exist, ignoring case and spacing, and falls back to a tick", () => {
    expect(names).toContain(iconForTitle("Discover"));
    expect(iconForTitle("  Hand-off ")).toBe("handoff");
    expect(iconForTitle("Something new")).toBe("check");
  });
});
