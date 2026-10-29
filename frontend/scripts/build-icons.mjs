// Writes public/icons/<name>.svg and public/icons/sprite.svg from src/components/icons/icons.json.
// Node only, no dependencies: `node scripts/build-icons.mjs` (or `npm run icons`).
import { mkdirSync, readFileSync, writeFileSync } from "node:fs";
import { dirname, join } from "node:path";
import { fileURLToPath } from "node:url";

const root = join(dirname(fileURLToPath(import.meta.url)), "..");
const icons = JSON.parse(readFileSync(join(root, "src/components/icons/icons.json"), "utf8"));
const outDir = join(root, "public/icons");
mkdirSync(outDir, { recursive: true });

const attrs = (a) =>
  Object.entries(a)
    .map(([k, v]) => `${k}="${v}"`)
    .join(" ");
const inner = (shapes) => shapes.map(([tag, a]) => `<${tag} ${attrs(a)}/>`).join("");
const style = 'fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"';

const names = Object.keys(icons).sort();
for (const name of names) {
  const svg = `<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" width="24" height="24" ${style}>${inner(icons[name])}</svg>\n`;
  writeFileSync(join(outDir, `${name}.svg`), svg);
}
const sprite =
  `<svg xmlns="http://www.w3.org/2000/svg" style="display:none">` +
  names.map((n) => `<symbol id="${n}" viewBox="0 0 24 24" ${style}>${inner(icons[n])}</symbol>`).join("") +
  `</svg>\n`;
writeFileSync(join(outDir, "sprite.svg"), sprite);
console.log(`wrote ${names.length} icons and sprite.svg to public/icons`);
