import type { Project } from "@/lib/content/schema";

/**
 * DEVELOPMENT FIXTURES for the four approved projects (decision D-08: Afrimall, Photonnic, Qavero,
 * Cadence Storefront). Bizma and the Cadence admin are never part of this portfolio.
 *
 * Every record is `status: "review"`, NOT "published". Written client permission to show these
 * screenshots (D-09) and the way KMD-built work is credited to NexxBuild (D-22) are not recorded,
 * and the owner approves each project separately. Review records appear only in a non-production
 * preview (CONTENT_PREVIEW=true) and never in production pages, links or the sitemap. To publish a
 * project: record the permission in docs/M1-DECISIONS-AND-OPEN-QUESTIONS.md, then change that one
 * record's status to "published".
 *
 * Copy states only what the product visibly does or the owner has verified. `outcomes` stays empty
 * because no measured result with a source and a permission exists. `challenge`-style claims are not
 * written for the same reason. Technology labels (versions) come from the homepage project details.
 */
export const projectFixtures: Project[] = [
  {
    slug: "afrimall",
    name: "Afrimall",
    category: "Website, CMS, quote engine",
    summary:
      "Public site, CMS admin, quote and supplier engine and a client portal for an African agricultural export group.",
    status: "review",
    order: 1,
    cover: {
      url: "/work/afrimall-home.webp",
      width: 1200,
      height: 834,
      alt: "Afrimall homepage with the headline Connecting African Products to Global Markets",
    },
    services: ["website-design-development", "custom-software-web-applications"],
    context: [
      "Afrimall is an agricultural export group that sources and exports products from Ghana. Its website presents the business and gives buyers a clear way to request a quote.",
    ],
    work: [
      {
        title: "Public website",
        description:
          "Presents the group and its products, with a request-a-quote button in the header and on the homepage.",
      },
      {
        title: "CMS admin",
        description: "An admin area where the team manages the site's content.",
      },
      {
        title: "Quote and supplier engine",
        description: "The system behind the quote requests and the suppliers who fulfil them.",
      },
      {
        title: "Client portal",
        description: "A signed-in area for clients.",
      },
    ],
    solution: [],
    technologies: [
      { id: "laravel", label: "Laravel 13" },
      { id: "react", label: "React 19" },
      { id: "inertia" },
      { id: "typescript" },
      { id: "tailwindcss", label: "Tailwind CSS 4" },
    ],
    screenshots: [
      {
        media: {
          url: "/work/afrimall-home.webp",
          width: 1200,
          height: 834,
          alt: "Afrimall homepage with the headline Connecting African Products to Global Markets and a Request a quote button",
        },
        caption: "The public homepage.",
      },
    ],
    outcomes: [],
    seo: {
      title: "Afrimall: website, CMS and quote engine",
      description:
        "A public website, CMS admin, quote and supplier engine and client portal built for an African agricultural export group.",
    },
  },
  {
    slug: "photonnic",
    name: "Photonnic",
    category: "Mobile app",
    summary: "A private, local-first photo diary. One photo a day, kept on your phone.",
    status: "review",
    order: 2,
    cover: {
      url: "/work/photonnic-trio.webp",
      width: 1600,
      height: 1000,
      alt: "Photonnic app: a calendar of daily photos, a single day with a caption, and a look-back list",
    },
    services: ["mobile-app-development"],
    context: ["Photonnic is a photo diary for one photo a day. The photos are kept on the phone."],
    work: [
      {
        title: "Calendar of days",
        description: "Each day with a photo shows as a tile, month by month.",
      },
      {
        title: "Day view",
        description:
          "A single day with its photo and a short caption, and a strip to move between days.",
      },
      {
        title: "Look back",
        description: "The same day in earlier months, shown together.",
      },
      {
        title: "Installable web app",
        description: "Installs on a phone like an app and keeps its data on the device.",
      },
    ],
    solution: [
      "Photos and captions are kept on the phone, in the browser's own database (IndexedDB).",
      "The interface is designed for one-handed use: a capture button, a calendar, and a bottom bar that switches between the three views.",
    ],
    technologies: [{ id: "pwa" }, { id: "indexeddb" }, { id: "vite" }],
    screenshots: [
      {
        media: {
          url: "/work/photonnic-calendar.webp",
          width: 540,
          height: 1174,
          alt: "Photonnic calendar view with a tile for each day that has a photo",
        },
        caption: "The calendar.",
      },
      {
        media: {
          url: "/work/photonnic-detail.webp",
          width: 540,
          height: 1174,
          alt: "Photonnic day view with a full photo, a caption and a strip of other days",
        },
        caption: "A single day.",
      },
    ],
    outcomes: [],
    seo: {
      title: "Photonnic: a private, local-first photo diary",
      description:
        "A phone-first photo diary that keeps one photo a day on the device, built as an installable web app with on-device storage.",
    },
  },
  {
    slug: "qavero",
    name: "Qavero",
    category: "SaaS, automation",
    summary: "A workflow automation platform with a visual canvas, built on Laravel and React.",
    status: "review",
    order: 3,
    cover: {
      url: "/work/qavero-canvas.webp",
      width: 1280,
      height: 800,
      alt: "Qavero workflow canvas with an event trigger, a yes or no condition and an email step",
    },
    services: ["custom-software-web-applications", "ai-business-automation"],
    context: [
      "Qavero lets people build workflows that run on their own: something happens, the flow checks it and then acts.",
    ],
    work: [
      {
        title: "Visual workflow canvas",
        description:
          "Flows are built from blocks on a canvas, with a toolbox of logic blocks and action blocks.",
      },
      {
        title: "Step settings",
        description: "Each step has plain-language settings, such as the rule a condition checks.",
      },
      {
        title: "Test and publish",
        description: "A flow can be tested before it is published.",
      },
      {
        title: "Workspace",
        description: "A home view listing workflows, templates and run history.",
      },
    ],
    solution: [
      "A flow starts from a trigger, such as an event received, passes through logic blocks such as a yes or no condition or a delay, and finishes with action blocks such as sending an email or an HTTP request.",
      "The canvas is built in the browser with React on a Laravel backend.",
    ],
    technologies: [
      { id: "laravel", label: "Laravel 13" },
      { id: "react", label: "React 19" },
      { id: "inertia", label: "Inertia 3" },
      { id: "typescript" },
      { id: "tailwindcss", label: "Tailwind CSS 4" },
      { id: "threejs" },
    ],
    screenshots: [
      {
        media: {
          url: "/work/qavero-canvas.webp",
          width: 1280,
          height: 800,
          alt: "Qavero workflow canvas with an event trigger, a yes or no condition and an email step",
        },
        caption: "The workflow canvas.",
      },
      {
        media: {
          url: "/work/qavero-home.webp",
          width: 1280,
          height: 800,
          alt: "Qavero workspace home listing recent workflows and templates",
        },
        caption: "The workspace.",
      },
      {
        media: {
          url: "/work/qavero-hero.webp",
          width: 1280,
          height: 800,
          alt: "Qavero marketing page with a globe of connected apps and the headline Turn busywork into workflows that run themselves",
        },
        caption: "The public site.",
      },
    ],
    outcomes: [],
    seo: {
      title: "Qavero: a workflow automation platform",
      description:
        "A workflow automation platform with a visual canvas for building, testing and publishing flows, built on Laravel and React.",
    },
  },
  {
    slug: "cadence-storefront",
    name: "Cadence Storefront",
    category: "E-commerce",
    summary: "A storefront with pre-orders, quick view, product comparison and image search.",
    status: "review",
    order: 4,
    cover: {
      url: "/work/cadence-shop.webp",
      width: 1280,
      height: 720,
      alt: "Cadence Storefront shop page with category filters and a product grid",
    },
    services: ["ecommerce-development"],
    context: [
      "Cadence Storefront is a customer-facing online store. Shoppers browse by category, compare products, pre-order items and follow their orders.",
    ],
    work: [
      {
        title: "Shop and filters",
        description: "A product grid with category filters and several layout choices.",
      },
      {
        title: "Pre-orders and availability",
        description: "The store has separate Available Now and Pre-Order areas.",
      },
      {
        title: "Quick view and comparison",
        description: "Shoppers open a product in place and compare items side by side.",
      },
      {
        title: "Search, wishlist and order tracking",
        description:
          "Text and image search, a wishlist, an account area and a page to track an order.",
      },
    ],
    solution: ["The store is built on Laravel with a React interface."],
    technologies: [
      { id: "laravel", label: "Laravel 13" },
      { id: "react", label: "React 19" },
      { id: "inertia", label: "Inertia 3" },
      { id: "typescript" },
      { id: "tailwindcss", label: "Tailwind CSS 4" },
      { id: "framer-motion" },
    ],
    screenshots: [
      {
        media: {
          url: "/work/cadence-shop.webp",
          width: 1280,
          height: 720,
          alt: "Cadence Storefront shop page with category filters and a product grid",
        },
        caption: "The shop page.",
      },
      {
        media: {
          url: "/work/cadence-home.webp",
          width: 1280,
          height: 720,
          alt: "Cadence Storefront homepage with a promotional banner and a row of shop categories",
        },
        caption: "The storefront homepage.",
      },
    ],
    outcomes: [],
    seo: {
      title: "Cadence Storefront: pre-orders, comparison and image search",
      description:
        "An e-commerce storefront with pre-orders, quick view, product comparison, image search and order tracking, built on Laravel and React.",
    },
  },
];
