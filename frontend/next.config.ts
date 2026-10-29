import type { NextConfig } from "next";

/**
 * Self-hosted Node runtime behind Nginx (see docs/M2-VPS-READINESS.md).
 * `standalone` output produces a minimal server in .next/standalone.
 * Static export is deliberately NOT used: metadata, revalidation and the
 * enquiry route handler need a running server (docs/ARCHITECTURE.md, Option 1).
 */
const securityHeaders = [
  { key: "X-Content-Type-Options", value: "nosniff" },
  { key: "Referrer-Policy", value: "strict-origin-when-cross-origin" },
  { key: "X-Frame-Options", value: "SAMEORIGIN" },
  { key: "Permissions-Policy", value: "camera=(), microphone=(), geolocation=()" },
];

const nextConfig: NextConfig = {
  output: "standalone",
  poweredByHeader: false,
  reactStrictMode: true,
  trailingSlash: false,
  images: {
    formats: ["image/avif", "image/webp"],
    // Add the Laravel media host here in M5, e.g. { protocol: "https", hostname: "cms.<domain>" }.
    remotePatterns: [],
  },
  // The homepage is the approved M1 mockup, served verbatim from /m1 (docs: owner instruction 2026-10-28).
  // The inner pages are generated from that same file by scripts/build-m1-pages.mjs (one header, one footer,
  // one stylesheet), so they cannot drift from it. They shadow the earlier React pages under src/app/{services,work,contact}.
  async rewrites() {
    return {
      beforeFiles: [
        { source: "/", destination: "/m1/index.html" },
        { source: "/services", destination: "/m1/pages/services.html" },
        { source: "/services/:slug", destination: "/m1/pages/services/:slug.html" },
        { source: "/work", destination: "/m1/pages/work.html" },
        { source: "/work/:slug", destination: "/m1/pages/work/:slug.html" },
        { source: "/contact", destination: "/m1/pages/contact.html" },
      ],
      afterFiles: [],
      fallback: [],
    };
  },
  async headers() {
    return [
      { source: "/:path*", headers: securityHeaders },
      // Homepage images, font and three.js: unversioned file names, so a week of caching with background refresh.
      {
        source: "/m1/(assets|fonts-open|vendor)/:path*",
        headers: [{ key: "Cache-Control", value: "public, max-age=604800, stale-while-revalidate=86400" }],
      },
    ];
  },
};

export default nextConfig;
