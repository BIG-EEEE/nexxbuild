import { Check, Link2 } from 'lucide-react';
import { useState } from 'react';

/**
 * Article social sharing (M13.1 §5 — required article-page element).
 * Text glyphs instead of brand logo icons: lucide-react dropped brand
 * marks, and a plain "X"/"in"/"f" avoids any trademark-reproduction risk
 * a redrawn logo would carry.
 */
export function SocialShare({ url, title }: { url: string; title: string }) {
    const [copied, setCopied] = useState(false);

    const encodedUrl = encodeURIComponent(url);
    const encodedTitle = encodeURIComponent(title);

    const links = [
        {
            label: 'X',
            name: 'Share on X',
            href: `https://twitter.com/intent/tweet?url=${encodedUrl}&text=${encodedTitle}`,
        },
        {
            label: 'in',
            name: 'Share on LinkedIn',
            href: `https://www.linkedin.com/sharing/share-offsite/?url=${encodedUrl}`,
        },
        {
            label: 'f',
            name: 'Share on Facebook',
            href: `https://www.facebook.com/sharer/sharer.php?u=${encodedUrl}`,
        },
    ];

    async function copyLink() {
        try {
            await navigator.clipboard.writeText(url);
            setCopied(true);
            setTimeout(() => setCopied(false), 2000);
        } catch {
            // Clipboard access can be denied by the browser — the link
            // itself is still visible in the address bar, so this is a
            // silent no-op rather than an error state worth surfacing.
        }
    }

    return (
        <div className="flex items-center gap-2">
            <span className="text-xs font-semibold uppercase tracking-wider text-dim">Share</span>
            {links.map((link) => (
                <a
                    key={link.label}
                    href={link.href}
                    target="_blank"
                    rel="noopener noreferrer"
                    aria-label={link.name}
                    className="neu-subtle flex h-8 w-8 items-center justify-center rounded-full text-xs font-semibold text-muted transition-colors hover:text-ink"
                >
                    {link.label}
                </a>
            ))}
            <button
                type="button"
                onClick={copyLink}
                aria-label="Copy link"
                className="neu-subtle flex h-8 w-8 items-center justify-center rounded-full text-muted transition-colors hover:text-ink"
            >
                {copied ? (
                    <Check size={14} className="text-emerald-600 dark:text-emerald-400" />
                ) : (
                    <Link2 size={14} />
                )}
            </button>
        </div>
    );
}
