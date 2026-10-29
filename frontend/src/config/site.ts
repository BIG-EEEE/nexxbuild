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
   * Supplied by the owner on 2026-10-29 (decision D-11, partly): two emails and two phone numbers.
   * No postal address, opening hours or social profiles have been supplied, so none is shown.
   * Structured data and the footer render only what exists.
   */
  contact: {
    /** Primary address, used in structured data and the footer. */
    email: "enquiries@nexxbuild.org" as string | undefined,
    emails: ["enquiries@nexxbuild.org", "sales@nexxbuild.org"],
    phones: [
      { display: "+233 59 193 2184", tel: "+233591932184" },
      { display: "+233 53 562 5178", tel: "+233535625178" },
    ],
  },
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
