import {
    siCss,
    siElementor,
    siFigma,
    siHtml5,
    siJavascript,
    siLaravel,
    siMysql,
    siPhp,
    siReact,
    siStripe,
    siTailwindcss,
    siTypescript,
    siWoocommerce,
    siWordpress,
} from 'simple-icons';

/**
 * Real, self-hosted brand marks (M2.1 precedent — never hotlinked). Not
 * every technology in the DB has an accurate mark in simple-icons (Paystack,
 * Rank Math, ACF, "Automation APIs" aren't indexed there) — those fall back
 * to a text initial in <TechnologyIcon>, same pattern as the hero's ChatGPT
 * fallback.
 */
const ICON_PATHS: Record<string, string> = {
    wordpress: siWordpress.path,
    laravel: siLaravel.path,
    react: siReact.path,
    typescript: siTypescript.path,
    php: siPhp.path,
    javascript: siJavascript.path,
    mysql: siMysql.path,
    figma: siFigma.path,
    tailwindcss: siTailwindcss.path,
    woocommerce: siWoocommerce.path,
    stripe: siStripe.path,
    elementor: siElementor.path,
    html5: siHtml5.path,
    css: siCss.path,
};

export function technologyIconPath(icon: string | null): string | null {
    if (!icon) return null;

    return ICON_PATHS[icon] ?? null;
}
