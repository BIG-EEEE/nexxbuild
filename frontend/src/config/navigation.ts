/**
 * Navigation is configuration, not markup. `href` values are same-page anchors for sections that
 * exist in the M2 shell. Routes from docs/SITEMAP.md that are not built yet are listed in
 * `routes.ts` with status "planned" and are never linked or put in the sitemap until they exist.
 */
export type NavItem = { label: string; href: string; section?: string };

export const primaryNav: NavItem[] = [
  { label: "Services", href: "/#services", section: "services" },
  { label: "Work", href: "/#work", section: "work" },
  { label: "Contact", href: "/#contact", section: "contact" },
];

export const primaryCta = { label: "Start a project", href: "/contact" } as const;
export const secondaryCta = { label: "Explore our work", href: "/#work" } as const;
