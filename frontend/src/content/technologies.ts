import type { Technology } from "@/lib/content/schema";

/**
 * Technology catalogue. Logos are the official coloured marks (docs: owner rule, no outline rings).
 * Brand-use terms are still open under decision D-21: check each brand's guidelines before launch.
 * Entries without a logo render as plain text chips; no logo is invented or recoloured.
 */
export const technologies: Technology[] = [
  { id: "laravel", name: "Laravel", logo: "/tech/color/laravel.svg" },
  { id: "react", name: "React", logo: "/tech/color/react.svg" },
  { id: "nextjs", name: "Next.js", logo: "/tech/color/nextjs.svg" },
  { id: "typescript", name: "TypeScript", logo: "/tech/color/typescript.svg" },
  { id: "tailwindcss", name: "Tailwind CSS", logo: "/tech/color/tailwindcss.svg" },
  { id: "framer-motion", name: "Framer Motion", logo: "/tech/color/framer.svg" },
  { id: "nodejs", name: "Node.js", logo: "/tech/color/nodejs.svg" },
  { id: "php", name: "PHP", logo: "/tech/color/php.svg" },
  { id: "mysql", name: "MySQL", logo: "/tech/color/mysql.svg" },
  { id: "wordpress", name: "WordPress", logo: "/tech/color/wordpress.svg" },
  { id: "stripe", name: "Stripe", logo: "/tech/color/stripe.svg" },
  { id: "shopify", name: "Shopify", logo: "/tech/color/shopify.svg" },
  { id: "inertia", name: "Inertia" },
  { id: "threejs", name: "three.js" },
  { id: "vite", name: "Vite" },
  { id: "pwa", name: "Installable web app (PWA)" },
  { id: "indexeddb", name: "IndexedDB" },
];
