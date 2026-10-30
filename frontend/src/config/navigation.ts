/**
 * Navigation is configuration, not markup. The six items and their order are the approved homepage
 * header's. Services and Contact open their pages; Stack, Process and Reviews are sections of the
 * homepage (no separate pages exist), so they open the homepage at that section. There is no Work
 * item: the "Our work" button beside it covers that page (owner decision 2026-10-29), and About us is
 * linked ahead of its page. Routes from docs/SITEMAP.md that are not built yet are listed in
 * `routes.ts` with status "planned" and are never linked.
 */
export type NavItem = { label: string; href: string; section?: string };

export const primaryNav: NavItem[] = [
  // "Our work" is the header button, so the bar offers About us instead of a second Work link.
  // The /about page is not built yet (owner: the link is in place, the page comes later).
  { label: "About us", href: "/about" },
  { label: "Stack", href: "/#stack" },
  { label: "Services", href: "/services" },
  { label: "Process", href: "/#process" },
  { label: "Reviews", href: "/#reviews" },
  { label: "Contact", href: "/contact" },
];

/**
 * The full-screen menu is the homepage's: the bar's six items with Work after Services (the bar has
 * the "Our work" button instead).
 */
export const menuNav: NavItem[] = [
  ...primaryNav.slice(0, 3),
  { label: "Work", href: "/work" },
  ...primaryNav.slice(3),
];

/** Primary navigation for this deployment. */
export function navItems(_options: { hasWork: boolean }): NavItem[] {
  return primaryNav;
}

export const primaryCta = { label: "Start a project", href: "/contact" } as const;
export const secondaryCta = { label: "Explore our work", href: "/work" } as const;
