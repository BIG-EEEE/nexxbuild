/**
 * Navigation is configuration, not markup. Items point to real routes only. "Work" is offered only
 * when at least one project is visible (see `navItems`), so production never links to an empty
 * portfolio while projects wait for the owner's approval. Routes from docs/SITEMAP.md that are not
 * built yet are listed in `routes.ts` with status "planned" and are never linked.
 */
export type NavItem = { label: string; href: string; section?: string };

export const primaryNav: NavItem[] = [
  { label: "Services", href: "/services" },
  // "Our work" is the header button, so the bar offers About us instead of a second Work link.
  // The /about page is not built yet (owner: the link is in place, the page comes later).
  { label: "About us", href: "/about" },
  { label: "Contact", href: "/contact" },
];

/** Primary navigation for this deployment. */
export function navItems(_options: { hasWork: boolean }): NavItem[] {
  return primaryNav;
}

export const primaryCta = { label: "Start a project", href: "/contact" } as const;
export const secondaryCta = { label: "Explore our work", href: "/work" } as const;
