/**
 * URL policy (docs/SITEMAP.md): one canonical origin, lowercase paths, hyphenated slugs,
 * no trailing slash, no query string or fragment in canonicals.
 */
export function normalisePath(input: string): string {
  const [pathOnly = ""] = input.split(/[?#]/);
  const withSlash = pathOnly.startsWith("/") ? pathOnly : `/${pathOnly}`;
  const collapsed = withSlash.replace(/\/{2,}/g, "/").toLowerCase();
  return collapsed.length > 1 ? collapsed.replace(/\/+$/, "") : "/";
}

export function absoluteUrl(origin: string, path: string): string {
  const base = origin.replace(/\/+$/, "");
  const p = normalisePath(path);
  return p === "/" ? base : `${base}${p}`;
}
