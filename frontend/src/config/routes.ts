/**
 * Single source of truth for which public routes exist. The sitemap and robots rules read this
 * list, so a route cannot appear in search-facing output before it is built.
 * Paths follow docs/SITEMAP.md: lowercase, hyphenated, no trailing slash.
 */
export type RouteEntry = {
  path: string;
  /** "live" = implemented in this repo. "planned" = scheduled for a later milestone. */
  status: "live" | "planned";
  indexable: boolean;
  /**
   * The route is listed in the sitemap only when this content exists and is visible. /work lists
   * projects, so it is left out while every project waits for approval.
   */
  requiresContent?: "projects";
  milestone: string;
  changeFrequency?: "weekly" | "monthly" | "yearly";
  priority?: number;
};

export const routes: RouteEntry[] = [
  {
    path: "/",
    status: "live",
    indexable: true,
    milestone: "M2 shell, M3 full",
    changeFrequency: "monthly",
    priority: 1,
  },
  {
    path: "/contact",
    status: "live",
    indexable: true,
    milestone: "M2 form foundation, M6 enquiries",
    changeFrequency: "yearly",
    priority: 0.5,
  },
  {
    path: "/services",
    status: "live",
    indexable: true,
    milestone: "M4",
    changeFrequency: "monthly",
    priority: 0.8,
  },
  {
    path: "/work",
    status: "live",
    indexable: true,
    requiresContent: "projects",
    milestone: "M4",
    changeFrequency: "monthly",
    priority: 0.8,
  },
  {
    path: "/about",
    status: "live",
    indexable: true,
    milestone: "M7",
    changeFrequency: "monthly",
    priority: 0.7,
  },
  { path: "/process", status: "planned", indexable: true, milestone: "M7" },
  { path: "/privacy", status: "planned", indexable: true, milestone: "M7" },
  { path: "/terms", status: "planned", indexable: true, milestone: "M7" },
];

/**
 * True for a route that is listed but not built yet. A link to it may exist (the owner asked for
 * "About us" ahead of its page), but it must not be prefetched: the prefetch request for a page that
 * does not exist never settles, which keeps the browser busy and stalls any "network idle" wait.
 */
export const isPlannedPath = (path: string) =>
  routes.some((r) => r.path === path && r.status === "planned");

export const sitemapRoutes = () => routes.filter((r) => r.status === "live" && r.indexable);
