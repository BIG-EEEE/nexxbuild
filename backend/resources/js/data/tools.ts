import { siClaude, siCss, siFigma, siHtml5, siReact, siTypescript, siWordpress } from 'simple-icons';

/**
 * Tools/technologies shown as badges around the hero portrait. Real brand
 * marks (self-hosted via the simple-icons package, not hotlinked from a
 * CDN) rather than text labels. Same editable-data pattern as services/
 * projects/products — genuinely centralized content, just not yet
 * database-backed (that's the admin CMS in M10, per the M2.1 boundary).
 *
 * ChatGPT is intentionally text-only: simple-icons no longer ships an
 * OpenAI/ChatGPT mark (only unrelated products like "OpenAI Gym"), and
 * shipping the wrong logo to fill the slot would misrepresent the brand.
 */
export interface Tool {
    name: string;
    path?: string; // simple-icons SVG path data; omitted falls back to a text badge
}

export const tools: Tool[] = [
    { name: 'WordPress', path: siWordpress.path },
    { name: 'Figma', path: siFigma.path },
    { name: 'HTML', path: siHtml5.path },
    { name: 'CSS', path: siCss.path },
    { name: 'React', path: siReact.path },
    { name: 'TypeScript', path: siTypescript.path },
    { name: 'Claude', path: siClaude.path },
    { name: 'ChatGPT' },
];
