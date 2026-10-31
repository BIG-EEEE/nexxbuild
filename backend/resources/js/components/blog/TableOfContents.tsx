import { type HeadingData } from '@/types/blocks';
import { type Post } from '@/types/models';

/**
 * "On this page" navigation, derived from the article's own H2 heading
 * blocks — never a separately-authored list, so it can't drift out of
 * sync with the actual content. Sticky rail on large screens only; on
 * narrower viewports the headings are already reachable by scrolling.
 */
export function TableOfContents({ blocks }: { blocks: Post['content'] }) {
    const headings = blocks
        .filter((block) => block.type === 'heading' && (block.data as HeadingData).level === 2)
        .map((block) => (block.data as HeadingData).text);

    if (headings.length < 2) return null;

    function slugFor(text: string): string {
        return text
            .toLowerCase()
            .replace(/[^a-z0-9]+/g, '-')
            .replace(/^-+|-+$/g, '');
    }

    return (
        <nav aria-label="On this page" className="sticky top-24">
            <p className="text-xs font-semibold uppercase tracking-wider text-dim">On this page</p>
            <ul className="mt-3 flex flex-col gap-2 border-l border-divider pl-4">
                {headings.map((text) => (
                    <li key={text}>
                        <a
                            href={`#${slugFor(text)}`}
                            className="text-sm leading-snug text-muted hover:text-ink"
                        >
                            {text}
                        </a>
                    </li>
                ))}
            </ul>
        </nav>
    );
}
