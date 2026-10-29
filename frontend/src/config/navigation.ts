/**
 * Navigation is configuration, not markup. The six items and their order are the approved homepage
 * header's. Services, Work and Contact open their pages; Stack, Process and Reviews are sections of the
 * homepage (no separate pages exist), so they open the homepage at that section. "Work" is offered only
 * when at least one project is visible (see `navItems`), so production never links to an empty
 * portfolio while projects wait for the owner's approval. Routes from docs/SITEMAP.md that are not
 * built yet are listed in `routes.ts` with status "planned" and are never linked.
 */
export type NavItem = { label: string; href: string; section?: string };

export const primaryNav: NavItem[] = [
  { label: "Services", href: "/services" },
  { label: "Work", href: "/work" },
  { label: "Stack", href: "/#stack" },
  { label: "Process", href: "/#process" },
  { label: "Reviews", href: "/#reviews" },
  { label: "Contact", href: "/contact" },
];

/** Primary navigation for this deployment. Drops "Work" while no project is visible. */
export function navItems({ hasWork }: { hasWork: boolean }): NavItem[] {
  return primaryNav.filter((item) => item.href !== "/work" || hasWork);
}

export const primaryCta = { label: "Start a project", href: "/contact" } as const;
export const secondaryCta = { label: "Explore our work", href: "/work" } as const;
