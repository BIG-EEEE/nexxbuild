import { defineConfig, devices } from "@playwright/test";

/**
 * Two modes, because the project pages are deliberately hidden in production until the owner
 * approves them (src/lib/content/visibility.ts):
 *   E2E_MODE=production (default): APP_ENV=production. Unapproved projects must be invisible.
 *   E2E_MODE=preview: APP_ENV=staging with CONTENT_PREVIEW=true. Every page can be exercised.
 * Run both: `npm run test:e2e` then `E2E_MODE=preview npm run test:e2e`. They use different ports,
 * and each starts from its own build (visibility is decided at build time for static pages).
 */
const MODE = process.env.E2E_MODE === "preview" ? "preview" : "production";
const PORT = MODE === "preview" ? 3101 : 3100;

export default defineConfig({
  testDir: "./e2e",
  // Warms the fresh build (pages and their assets) so the first tests are not timed out by cold starts.
  globalSetup: "./e2e/global-setup.ts",
  fullyParallel: true,
  workers: 2,
  retries: 0,
  reporter: [["list"]],
  use: { baseURL: `http://127.0.0.1:${PORT}`, trace: "retain-on-failure" },
  // Uses the system Chrome so no browser download is needed.
  projects: [{ name: "chrome", use: { ...devices["Desktop Chrome"], channel: "chrome" } }],
  webServer: {
    command: `npm run build:standalone && node .next/standalone/server.js`,
    url: `http://127.0.0.1:${PORT}/api/health`,
    reuseExistingServer: false,
    timeout: 300_000,
    env: {
      PORT: String(PORT),
      HOSTNAME: "127.0.0.1",
      SITE_URL: `http://127.0.0.1:${PORT}`,
      APP_ENV: MODE === "preview" ? "staging" : "production",
      CONTENT_PREVIEW: MODE === "preview" ? "true" : "false",
    },
  },
});
