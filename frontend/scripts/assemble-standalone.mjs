// Completes `next build` output for the self-hosted runtime. The standalone bundle intentionally
// omits `public/` and `.next/static/`; copy them next to server.js so one directory is runnable:
//   node .next/standalone/server.js
import { cp, mkdir, access } from "node:fs/promises";
import path from "node:path";

const root = path.resolve(import.meta.dirname, "..");
const standalone = path.join(root, ".next", "standalone");

await access(path.join(standalone, "server.js")).catch(() => {
  console.error("No standalone build found. Run `npm run build` first.");
  process.exit(1);
});

await cp(path.join(root, "public"), path.join(standalone, "public"), { recursive: true });
await mkdir(path.join(standalone, ".next"), { recursive: true });
await cp(path.join(root, ".next", "static"), path.join(standalone, ".next", "static"), {
  recursive: true,
});
await mkdir(path.join(standalone, ".next", "cache"), { recursive: true });
console.log("Standalone bundle ready: node .next/standalone/server.js");
