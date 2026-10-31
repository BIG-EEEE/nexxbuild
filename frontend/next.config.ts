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
  // Development only: lets a phone on the same Wi-Fi load the dev server's scripts (Next blocks every origin but localhost by default).
  allowedDevOrigins: ["172.20.10.4", "192.168.*.*", "10.*.*.*", "172.*.*.*", "*.local"],
  poweredByHeader: false,
  reactStrictMode: true,
  trailingSlash: false,
  images: {
    formats: ["image/avif", "image/webp"],
    // Pictures, logos and icons live in the CMS media library and are served from the admin host.
    remotePatterns: [{ protocol: "https", hostname: "admin.nexxbuild.org", pathname: "/storage/**" }],
  },
  // The homepage is the approved M1 mockup, served verbatim from /m1 (docs: owner instruction 2026-10-28).
  async rewrites() {
    return { beforeFiles: [{ source: "/", destination: "/m1/index.html" }], afterFiles: [], fallback: [] };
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
