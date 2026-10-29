import type { Service } from "@/lib/content/schema";

/**
 * DEVELOPMENT FIXTURES for the six launch services (docs/CONTENT-STRATEGY.md, section 3; decision
 * D-07 "approved services" is still open, but the same six are on the owner-approved homepage).
 * Replaced by the Laravel `Service` model in M5; the shapes already match docs/CONTENT-MODEL.md.
 *
 * Copy rules: describe work we can evidence from the four real projects, state no price, timeline,
 * statistic, guarantee or "years of experience", and name no payment gateway or platform beyond what
 * the approved homepage already shows. Items still needing the owner are listed in
 * docs/M5-CMS-HANDOFF.md ("Unresolved decisions").
 */
export const serviceFixtures: Service[] = [
  {
    slug: "website-design-development",
    icon: "/3d/icons/computer.webp",
    name: "Website design and development",
    tier: "primary",
    order: 1,
    status: "published",
    summary: "Business sites and landing pages that load fast and explain what you do.",
    headline: "Business websites that explain what you do.",
    intro: [
      "We design and build business websites and landing pages: the pages a customer reads before they decide to call, order or ask for a quote.",
      "Each site is planned around your content and the one action you want a visitor to take. We agree up front how the content will be edited after launch.",
    ],
    problems: [
      "The current site is out of date, slow, or hard to use on a phone.",
      "Visitors cannot tell quickly what the business does or how to get in touch.",
      "Changing a sentence or a photo means waiting for a developer.",
    ],
    deliverables: [
      {
        title: "Structure and content plan",
        description: "Which pages exist, what each one says, and the action each one leads to.",
      },
      {
        title: "Design for phone and desktop",
        description:
          "Layouts designed for small screens first, then widened, in light and dark themes where the brand calls for it.",
      },
      {
        title: "Build and launch",
        description:
          "Built on the stack the project calls for (Laravel, React, Next.js or WordPress), tested, deployed and verified in production.",
      },
      {
        title: "Content management where it is needed",
        description:
          "An admin for the team to edit pages and content, as on the Afrimall site, when the site will change often.",
      },
      {
        title: "Search-ready foundations",
        description:
          "Page titles and descriptions, a sitemap, clean URLs and structured data that states only what is true.",
      },
    ],
    technologies: [
      { id: "nextjs" },
      { id: "react" },
      { id: "laravel" },
      { id: "wordpress" },
      { id: "tailwindcss" },
      { id: "typescript" },
    ],
    faqs: [
      {
        question: "How is the price decided?",
        answer:
          "By scope: the number of pages, the amount of content to prepare, and any features such as a content admin or forms. Tell us what you need and we will explain what the work involves and what we still need to know before giving a figure.",
      },
      {
        question: "What do you need from us to start?",
        answer:
          "A short description of the business, who the site is for, the action you want visitors to take, and any material that already exists, such as a logo, photos or text. If something does not exist yet, we say so in the first conversation.",
      },
    ],
    relatedServices: ["ecommerce-development", "custom-software-web-applications"],
    seo: {
      title: "Website design and development",
      description:
        "Business websites and landing pages designed for phone and desktop, built on Laravel, React, Next.js or WordPress, and ready for search.",
    },
  },
  {
    slug: "ecommerce-development",
    icon: "/3d/icons/bag.webp",
    name: "E-commerce and marketplaces",
    tier: "primary",
    order: 2,
    status: "published",
    summary: "Storefronts, payments and order flows built around how you sell.",
    headline: "Online stores built around how you sell.",
    intro: [
      "We build storefronts and the order flow behind them: catalogue, cart, checkout, payments and order tracking.",
      "Features follow the way you trade. Cadence Storefront, for example, supports pre-orders, quick view, product comparison and image search. Marketplaces, where more than one seller shares a store, start from the same foundations and are scoped case by case.",
    ],
    problems: [
      "Sales depend on messages and phone calls that are hard to track.",
      "The current store does not fit how you sell, for example pre-orders or made-to-order items.",
      "Customers cannot find products or check where their order is.",
    ],
    deliverables: [
      {
        title: "Catalogue and product pages",
        description:
          "Categories, filters and product pages that make a large range easy to browse.",
      },
      {
        title: "Shopping features that match your trade",
        description:
          "Pre-orders, quick view, comparison, wishlists and search, chosen with you rather than added by default.",
      },
      {
        title: "Customer accounts and order tracking",
        description: "Accounts, wishlists and a way for customers to follow an order.",
      },
      {
        title: "Payments and delivery connections",
        description:
          "Payment and delivery providers connected to the store. The provider is chosen with you.",
      },
      {
        title: "Handover for your team",
        description: "A walkthrough and documentation so your team can run the store day to day.",
      },
    ],
    technologies: [
      { id: "laravel" },
      { id: "react" },
      { id: "typescript" },
      { id: "tailwindcss" },
      { id: "framer-motion" },
    ],
    faqs: [
      {
        question: "Can you build a store for a business that sells only a few products?",
        answer:
          "Yes. The scope follows the business, not the other way round. A small range may need a simpler store than a large catalogue, and we say so when we plan the work.",
      },
      {
        question: "Which payment provider will you use?",
        answer:
          "That depends on where you sell and what your customers use. We confirm the provider with you during planning, then connect and test it before launch.",
      },
    ],
    relatedServices: ["api-systems-integration", "website-design-development"],
    seo: {
      title: "E-commerce and marketplace development",
      description:
        "Storefronts with product catalogues, accounts, order tracking and payment connections, built around how your business sells.",
    },
  },
  {
    slug: "custom-software-web-applications",
    icon: "/3d/icons/cube.webp",
    name: "Custom software and web apps",
    tier: "primary",
    order: 3,
    status: "published",
    summary: "Portals, dashboards and internal systems tailored to your operations.",
    headline: "Custom software for the way your business runs.",
    intro: [
      "We build portals, dashboards and internal systems shaped around how an organisation actually works, instead of asking the organisation to adapt to a generic tool.",
      "Our recent products include a quote and supplier engine with a client portal for an export group, and a workflow automation platform with a visual canvas.",
    ],
    problems: [
      "Operations run on spreadsheets and messages that nobody fully trusts.",
      "Off-the-shelf tools cover most of the process but not the part that matters.",
      "Clients or suppliers need a place to see their own information.",
    ],
    deliverables: [
      {
        title: "Workflow mapping",
        description:
          "Who does what today, where the time goes, and what the system should take over first.",
      },
      {
        title: "Web apps, portals and dashboards",
        description:
          "Signed-in interfaces for your team, clients or suppliers, built for the tasks they do every day.",
      },
      {
        title: "Business engines",
        description:
          "Rules-based parts such as quote handling and supplier management, as built for Afrimall.",
      },
      {
        title: "Connections to the systems you already use",
        description:
          "Data moves between the new system and the tools you keep, instead of being typed twice.",
      },
      {
        title: "Documentation and hand-off",
        description:
          "Credentials, documentation and a walkthrough, so nothing stays as knowledge only we hold.",
      },
    ],
    technologies: [
      { id: "laravel" },
      { id: "react" },
      { id: "inertia" },
      { id: "typescript" },
      { id: "tailwindcss" },
      { id: "mysql" },
    ],
    faqs: [
      {
        question: "When is custom software worth it over an off-the-shelf tool?",
        answer:
          "When the process that makes your business different does not fit a ready-made tool, or when you are already working around one with spreadsheets. We will tell you if an existing product fits and custom work is not needed.",
      },
      {
        question: "Do we have to define everything before you start?",
        answer:
          "No. The first step is understanding the business and its constraints. Scope is defined in planning, and not every project needs every step.",
      },
    ],
    relatedServices: ["ai-business-automation", "api-systems-integration"],
    seo: {
      title: "Custom software and web application development",
      description:
        "Portals, dashboards and internal systems built around how your operations work, on Laravel and React, with documentation and hand-off.",
    },
  },
  {
    slug: "mobile-app-development",
    icon: "/3d/icons/mobile.webp",
    name: "Mobile applications",
    tier: "primary",
    order: 4,
    status: "published",
    summary: "Phone-first products, from companion apps to standalone tools.",
    headline: "Apps designed for the phone first.",
    intro: [
      "We design and build phone-first products, from companion apps to standalone tools.",
      "Photonnic, a private photo diary that keeps its data on the device, is one we built as an installable web app. The right approach for your product is chosen with you, based on what it needs to do.",
    ],
    problems: [
      "Customers or staff do most of their work on a phone, and the current tool was made for a desktop.",
      "An idea needs a first working version before it is worth a larger build.",
      "Data needs to stay on the device, or the app needs to keep working without a connection.",
    ],
    deliverables: [
      {
        title: "Product and screen design",
        description:
          "Screens designed for small displays and one-handed use before any code is written.",
      },
      {
        title: "Build for the approach you choose",
        description:
          "An installable web app, as with Photonnic, or another route agreed in planning. The choice follows the product's needs.",
      },
      {
        title: "On-device storage and offline use",
        description:
          "Where the product needs it, data stays on the phone and the app keeps working without a connection.",
      },
      {
        title: "Testing and release",
        description:
          "Tested on real phones where we can, then released and handed over with documentation.",
      },
    ],
    technologies: [{ id: "pwa" }, { id: "indexeddb" }, { id: "vite" }],
    faqs: [
      {
        question: "Will it be a native app or a web app?",
        answer:
          "We decide this with you in planning, based on what the product has to do and who will use it. Photonnic is an installable web app; other products may call for a different route.",
      },
      {
        question: "Can you build a first version to test an idea?",
        answer:
          "Yes. A first version with a small set of screens is a common way to learn whether an idea works before committing to more.",
      },
    ],
    relatedServices: ["custom-software-web-applications", "api-systems-integration"],
    seo: {
      title: "Mobile application development",
      description:
        "Phone-first apps, from companion apps to standalone tools, designed for small screens and built with on-device storage where it is needed.",
    },
  },
  {
    slug: "ai-business-automation",
    icon: "/3d/icons/setting.webp",
    name: "AI and business automation",
    tier: "supporting",
    order: 5,
    status: "published",
    summary: "Workflows that remove repeated manual work, with AI where it helps.",
    headline: "Automation for work that keeps repeating.",
    intro: [
      "We automate repeated manual work: a new order arrives, the right people are told, the next step starts. Where AI helps with a specific step, we use it for that step.",
      "Qavero, a workflow automation platform we built, lets people assemble these flows on a visual canvas from a trigger, conditions and actions, and test a flow before it goes live.",
    ],
    problems: [
      "The same information is copied between tools by hand every day.",
      "Messages and hand-offs depend on someone remembering to send them.",
      "A process works, but only while one particular person is around.",
    ],
    deliverables: [
      {
        title: "Process mapping",
        description:
          "Where the manual steps are, how often they run and what each one costs the team in time.",
      },
      {
        title: "Workflow design and build",
        description:
          "A trigger, the checks that follow it and the actions that complete the work, built and tested.",
      },
      {
        title: "Notifications and hand-offs",
        description:
          "The right person or system is told at the right moment, by email or a web request.",
      },
      {
        title: "AI for a named step",
        description:
          "Where a step needs reading, sorting or drafting, AI is added for that step, agreed in advance and reviewable by a person.",
      },
      {
        title: "Testing with real cases",
        description: "Flows are tried against real examples before they run on live work.",
      },
    ],
    technologies: [{ id: "laravel" }, { id: "react" }, { id: "typescript" }],
    faqs: [
      {
        question: "Do we need AI to automate a process?",
        answer:
          "Often not. Many repeated tasks need clear rules, not AI. We use AI where a step needs judgement that rules cannot express, and we say which step it is.",
      },
      {
        question: "What happens when an automated step fails?",
        answer:
          "We plan for failure from the start: the flow records what happened and tells a person, so work is not silently lost.",
      },
    ],
    relatedServices: ["custom-software-web-applications", "api-systems-integration"],
    seo: {
      title: "AI and business process automation",
      description:
        "Workflows that take over repeated manual work, with AI used for a specific step where it helps, tested on real cases before going live.",
    },
  },
  {
    slug: "api-systems-integration",
    icon: "/3d/icons/link.webp",
    name: "API and systems integration",
    tier: "supporting",
    order: 6,
    status: "published",
    summary: "Payments, stores and third-party services connected and kept in sync.",
    headline: "Connect the systems you already use.",
    intro: [
      "We connect payments, stores and third-party services to each other and to your own software, and keep the data between them in sync.",
      "Integration usually accompanies another piece of work, such as a store or a portal, but it can be a project on its own.",
    ],
    problems: [
      "Orders, stock or customer details have to be entered in more than one place.",
      "A payment, store or other service does not talk to the rest of the business.",
      "Your own system needs a clean way for other software to use its data.",
    ],
    deliverables: [
      {
        title: "Review of systems and data",
        description: "What each system holds, what needs to move and in which direction.",
      },
      {
        title: "Integrations with third-party services",
        description: "Payment providers, stores and other services connected through their APIs.",
      },
      {
        title: "Keeping data in sync",
        description:
          "Changes in one system reach the others, with a plan for what happens when a service is unavailable.",
      },
      {
        title: "APIs for your own systems",
        description:
          "A documented interface so other software can use your data in a controlled way.",
      },
    ],
    technologies: [
      { id: "stripe" },
      { id: "shopify" },
      { id: "wordpress" },
      { id: "laravel" },
      { id: "nodejs" },
      { id: "php" },
    ],
    faqs: [
      {
        question: "Which services can you integrate with?",
        answer:
          "Any service that offers a documented API. Tell us which systems you use and we will confirm what is possible and what it involves before any work starts.",
      },
      {
        question: "Can you fix an integration that already exists?",
        answer:
          "Often, yes. We start by reading how it works today and finding where data goes missing or arrives wrong, then agree what to change.",
      },
    ],
    relatedServices: ["ecommerce-development", "custom-software-web-applications"],
    seo: {
      title: "API and systems integration",
      description:
        "Payments, online stores and third-party services connected to your software and kept in sync, with a plan for when a connected service fails.",
    },
  },
];
