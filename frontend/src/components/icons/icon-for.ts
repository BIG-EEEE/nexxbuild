import type { IconName } from "./icon";

/**
 * Which icon sits beside which piece of service content. Explicit on purpose: a keyword guess puts the
 * wrong picture next to a sentence. Anything not listed falls back to a tick, so new content never
 * renders without an icon and never renders a misleading one.
 */
const byTitle: Record<string, IconName> = {
  // Engagement steps (homepage stepper and every service page)
  discover: "discover",
  plan: "plan",
  design: "design",
  build: "build",
  refine: "refine",
  launch: "launch",
  "hand-off": "handoff",

  // What is included, per service (src/content/services.ts)
  "structure and content plan": "plan",
  "design for phone and desktop": "design",
  "build and launch": "launch",
  "content management where it is needed": "document",
  "search-ready foundations": "discover",
  "catalogue and product pages": "ecommerce",
  "shopping features that match your trade": "target",
  "customer accounts and order tracking": "users",
  "payments and delivery connections": "api",
  "handover for your team": "handoff",
  "workflow mapping": "automation",
  "web apps, portals and dashboards": "software",
  "business engines": "database",
  "connections to the systems you already use": "api",
  "documentation and hand-off": "document",
  "product and screen design": "design",
  "build for the approach you choose": "build",
  "on-device storage and offline use": "mobile",
  "testing and release": "check",
  "process mapping": "plan",
  "workflow design and build": "automation",
  "notifications and hand-offs": "mail",
  "ai for a named step": "sparkles",
  "testing with real cases": "check",
  "review of systems and data": "discover",
  "integrations with third-party services": "api",
  "keeping data in sync": "database",
  "apis for your own systems": "key",
};

export function iconForTitle(title: string): IconName {
  return byTitle[title.trim().toLowerCase()] ?? "check";
}
