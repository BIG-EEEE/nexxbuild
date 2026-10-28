/**
 * DEVELOPMENT-ONLY FIXTURES. These are the four M1 mockup projects. Publication permission and
 * attribution are still open (decisions D-08, D-09, D-22), so they render only when
 * SHOW_DEV_FIXTURES=true and APP_ENV is not "production", always under a visible "Development
 * preview" label. They are not content and must never be shown as real NexxBuild clients.
 */
export type WorkFixture = {
  slug: string;
  name: string;
  category: string;
  summary: string;
  image: { src: string; width: number; height: number; alt: string };
};

export const workFixtures: WorkFixture[] = [
  {
    slug: "afrimall",
    name: "Afrimall",
    category: "Website, CMS, quote engine",
    summary:
      "Public site, CMS admin, quote and supplier engine and a client portal for an African agricultural export group.",
    image: { src: "/work/afrimall-home.webp", width: 1200, height: 834, alt: "Afrimall homepage" },
  },
  {
    slug: "photonnic",
    name: "Photonnic",
    category: "Mobile app",
    summary: "A private, local-first photo diary. One photo a day, kept on your phone.",
    image: {
      src: "/work/photonnic-trio.webp",
      width: 1600,
      height: 1000,
      alt: "Photonnic app: calendar, photo and look-back screens",
    },
  },
  {
    slug: "qavero",
    name: "Qavero",
    category: "SaaS, automation",
    summary: "A workflow automation platform with a visual canvas, built on Laravel and React.",
    image: { src: "/work/qavero-home.webp", width: 1280, height: 800, alt: "Qavero workspace" },
  },
  {
    slug: "cadence-storefront",
    name: "Cadence Storefront",
    category: "E-commerce",
    summary: "A storefront with pre-orders, quick view, product comparison and image search.",
    image: {
      src: "/work/cadence-home.webp",
      width: 1280,
      height: 720,
      alt: "Cadence storefront homepage",
    },
  },
];
