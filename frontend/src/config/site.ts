/** Facts about NexxBuild. Only verified or owner-stated facts belong here (docs/HOMEPAGE-CONTENT.md). */
export const site = {
  name: "NexxBuild",
  tagline: "Built for What's Next.",
  descriptor: "Software / Web / Automation",
  description:
    "NexxBuild designs and builds websites, WordPress and e-commerce, custom software, mobile apps and business automation.",
  locale: "en",
  /** Production target, pending decision D-03. Never hard-code this elsewhere: use SITE_URL. */
  productionDomain: "nexxbuild.org",
  logo: {
    markLight: "/brand/nexxbuild-icon.svg",
    markOnInk: "/brand/nexxbuild-icon-onink.svg",
    compactLight: "/brand/nexxbuild-horizontal-compact-light.svg",
    compactDark: "/brand/nexxbuild-horizontal-compact-dark.svg",
  },
  /**
   * Intentionally empty: no contact email, phone, address or social profiles have been
   * supplied (decisions D-11, D-03). Structured data and the footer render only what exists.
   */
  contact: { email: undefined as string | undefined },
  social: [] as { label: string; href: string }[],
} as const;

export const services = [
  {
    slug: "website-design-development",
    name: "Website design and development",
    summary: "Business sites and landing pages that load fast and explain what you do.",
  },
  {
    slug: "ecommerce-development",
    name: "E-commerce and marketplaces",
    summary: "Storefronts, payments and order flows built around how you sell.",
  },
  {
    slug: "custom-software-web-applications",
    name: "Custom software and web apps",
    summary: "Portals, dashboards and internal systems tailored to your operations.",
  },
  {
    slug: "mobile-app-development",
    name: "Mobile applications",
    summary: "Phone-first products, from companion apps to standalone tools.",
  },
  {
    slug: "ai-business-automation",
    name: "AI and business automation",
    summary: "Workflows that remove repeated manual work, with AI where it helps.",
  },
  {
    slug: "api-systems-integration",
    name: "API and systems integration",
    summary: "Payments, stores and third-party services connected and kept in sync.",
  },
] as const;
