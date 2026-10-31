import { describe, expect, it } from "vitest";
import { primaryNav } from "./navigation";
import { isPlannedPath, routes } from "./routes";

describe("isPlannedPath", () => {
  it("is true for routes that are listed but not built, false for live and unknown ones", () => {
    expect(isPlannedPath("/about")).toBe(true);
    expect(isPlannedPath("/privacy")).toBe(true);
    expect(isPlannedPath("/services")).toBe(false);
    expect(isPlannedPath("/contact")).toBe(false);
    expect(isPlannedPath("/not-a-route")).toBe(false);
  });

  it("covers every navigation link that points at a page that does not exist yet", () => {
    // A nav link to a planned page is allowed (owner decision), but it must be identified so the
    // header and the phone menu can switch prefetching off for it.
    const planned = primaryNav.filter((item) => isPlannedPath(item.href)).map((i) => i.href);
    expect(planned).toEqual(["/about"]);
    for (const path of planned) {
      expect(routes.find((r) => r.path === path)?.status).toBe("planned");
    }
  });
});
