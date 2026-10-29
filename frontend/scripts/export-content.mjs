#!/usr/bin/env node
/**
 * Exports the content that ships in the frontend (src/content, src/config) as one JSON file for the
 * Laravel importer: `php artisan nexxbuild:import-content`. Run from frontend/:
 *
 *   node scripts/export-content.mjs
 *
 * The frontend files are the verified source of truth today (docs/M5-CMS-HANDOFF.md), so the CMS is
 * seeded from them rather than from re-typed copy. Nothing is invented here: every field below is
 * read from a fixture, and anything the fixtures do not hold (postal address, working hours, social
 * profiles) is simply absent. The output is deterministic, so re-running it shows a clean diff.
 *
 * Needs Node 22.18+ (built-in TypeScript type stripping for the .ts fixtures).
 */
import { mkdirSync, writeFileSync } from "node:fs";
import { dirname, resolve } from "node:path";
import { fileURLToPath, pathToFileURL } from "node:url";

const root = resolve(dirname(fileURLToPath(import.meta.url)), "..");
const load = (rel) => import(pathToFileURL(resolve(root, rel)).href);

const [
  { serviceFixtures },
  { projectFixtures },
  { technologies },
  { engagementSteps },
  siteModule,
  navModule,
] = await Promise.all([
  load("src/content/services.ts"),
  load("src/content/projects.ts"),
  load("src/content/technologies.ts"),
  load("src/content/process.ts"),
  load("src/config/site.ts"),
  load("src/config/navigation.ts"),
]);

const out = {
  _generatedBy: "frontend/scripts/export-content.mjs",
  site: {
    name: siteModule.site.name,
    tagline: siteModule.site.tagline,
    descriptor: siteModule.site.descriptor,
    description: siteModule.site.description,
    contact: siteModule.site.contact,
    social: siteModule.site.social,
  },
  navigation: navModule.primaryNav,
  technologies,
  engagementSteps,
  services: serviceFixtures,
  projects: projectFixtures,
};

const target = resolve(root, "../backend/database/seeders/data/nexxbuild-content.json");
mkdirSync(dirname(target), { recursive: true });
writeFileSync(target, JSON.stringify(out, null, 2) + "\n", "utf8");

console.log(
  `Exported ${serviceFixtures.length} services, ${projectFixtures.length} projects, ` +
    `${technologies.length} technologies, ${navModule.primaryNav.length} navigation items -> ${target}`,
);
