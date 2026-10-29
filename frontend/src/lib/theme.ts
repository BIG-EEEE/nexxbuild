export type Theme = "dark" | "light";

/** Same key as the approved homepage (public/m1), so the chosen theme follows the visitor across pages. */
export const THEME_STORAGE_KEY = "nx-theme";
export const DEFAULT_THEME: Theme = "dark";

/**
 * Runs inline in <head> before first paint (no flash). Rules (owner decision D-24):
 *  - the server always renders data-theme="dark" and ignores prefers-color-scheme;
 *  - only an explicit, stored "light" choice switches to light;
 *  - storage can throw (private mode, blocked cookies), so it is wrapped in try/catch.
 * It also adds the `js` class that enables scroll-reveal hiding (content is visible without JS).
 */
export const themeInitScript = `(function(){var d=document.documentElement;d.classList.add("js");try{if(localStorage.getItem(${JSON.stringify(
  THEME_STORAGE_KEY,
)})==="light"){d.dataset.theme="light"}}catch(e){}})();`;

export function isTheme(value: unknown): value is Theme {
  return value === "dark" || value === "light";
}
