import { describe, expect, it } from "vitest";
import { sitemapRoutes, routes } from "@/config/routes";
import { isIndexableEnvironment, pageRobots } from "./indexing";
import { breadcrumbJsonLd, organizationJsonLd, serialiseJsonLd, websiteJsonLd } from "./jsonld";
import { absoluteUrl, normalisePath } from "./urls";

describe("url policy", () => {
  it("lowercases, strips query, fragment and trailing slashes", () => {
    expect(normalisePath("/Services/Web-Design/?utm=x#top")).toBe("/services/web-design");
    expect(normalisePath("contact///")).toBe("/contact");
    expect(normalisePath("/")).toBe("/");
  });

  it("builds absolute canonicals without a trailing slash", () => {
    expect(absoluteUrl("https://nexxbuild.org/", "/")).toBe("https://nexxbuild.org");
    expect(absoluteUrl("https://nexxbuild.org", "/contact/")).toBe("https://nexxbuild.org/contact");
  });
});

describe("indexing policy", () => {
  it("only production is indexable", () => {
    expect(isIndexableEnvironment("production")).toBe(true);
    expect(isIndexableEnvironment("staging")).toBe(false);
    expect(isIndexableEnvironment("development")).toBe(false);
  });

  it("noindexes non-indexable pages even in production", () => {
    expect(pageRobots("production", true)).toEqual({ index: true, follow: true });
    expect(pageRobots("production", false)).toEqual({ index: false, follow: false });
    expect(pageRobots("staging", true)).toEqual({ index: false, follow: false });
  });
});

describe("sitemap source", () => {
  it("lists only live, indexable routes", () => {
    const paths = sitemapRoutes().map((r) => r.path);
    expect(paths).toEqual(["/", "/services", "/work"]);
  });

  it("never exposes planned routes or noindex pages", () => {
    const planned = routes.filter((r) => r.status === "planned").map((r) => r.path);
    const listed = sitemapRoutes().map((r) => r.path);
    for (const p of planned) expect(listed).not.toContain(p);
    expect(listed).not.toContain("/contact");
  });
});

describe("structured data", () => {
  it("emits no invented facts: only the supplied email and telephone, nothing else", () => {
    const org = organizationJsonLd("https://nexxbuild.org");
    expect(org["@type"]).toBe("Organization");
    for (const forbidden of ["address", "aggregateRating", "review", "foundingDate", "sameAs"]) {
      expect(org).not.toHaveProperty(forbidden);
    }
    expect(org.email).toBe("enquiries@nexxbuild.org");
    expect(org.telephone).toBe("+233591932184");
  });

  it("links the website to the organization", () => {
    expect(websiteJsonLd("https://nexxbuild.org").publisher).toEqual({
      "@id": "https://nexxbuild.org/#organization",
    });
  });

  it("builds ordered breadcrumbs with absolute URLs", () => {
    const list = breadcrumbJsonLd("https://nexxbuild.org", [
      { name: "Home", path: "/" },
      { name: "Contact", path: "/contact" },
    ]);
    expect(list.itemListElement.map((i) => i.position)).toEqual([1, 2]);
    expect(list.itemListElement[1]?.item).toBe("https://nexxbuild.org/contact");
  });

  it("escapes </script> in serialised output", () => {
    expect(serialiseJsonLd({ name: "</script><script>alert(1)</script>" })).not.toContain(
      "</script>",
    );
  });
});
