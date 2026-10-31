/**
 * Pictures live in the CMS media library (served from the admin host). NEXT_PUBLIC_MEDIA_BASE is that
 * origin, e.g. https://admin.nexxbuild.org; when it is unset (local development, fixtures) the
 * website's own copies in /public are used. The library keeps the website's folder layout, so a
 * website path maps to /storage/media/<folder>/<rest>.
 */
const base = (process.env.NEXT_PUBLIC_MEDIA_BASE ?? "").replace(/\/+$/, "");

const FOLDERS: ReadonlyArray<readonly [prefix: string, folder: string]> = [
  ["/3d/icons/", "3d"],
  ["/tech/", "tech"],
  ["/icons/", "icons"],
  ["/brand/", "brand"],
];

/** True for an address a picture can be loaded from: absolute https or root-relative. */
export function isAssetUrl(value: string): boolean {
  return value.startsWith("/") || value.startsWith("https://");
}

/** The address to load a website picture from: the media library when configured, else the path itself. */
export function mediaAsset(path: string): string {
  if (!base || !path.startsWith("/")) return path;
  for (const [prefix, folder] of FOLDERS) {
    if (path.startsWith(prefix)) return `${base}/storage/media/${folder}/${path.slice(prefix.length)}`;
  }
  return path;
}
