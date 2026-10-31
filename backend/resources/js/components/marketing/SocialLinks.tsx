import { usePage } from '@inertiajs/react';
import {
    siBehance,
    siDiscord,
    siDribbble,
    siFacebook,
    siGithub,
    siInstagram,
    siTelegram,
    siThreads,
    siTiktok,
    siX,
    siYoutube,
} from 'simple-icons';
import { type SocialLink } from '@/types/models';

const ICON_PATHS: Record<string, string> = {
    github: siGithub.path,
    x: siX.path,
    tiktok: siTiktok.path,
    instagram: siInstagram.path,
    youtube: siYoutube.path,
    facebook: siFacebook.path,
    threads: siThreads.path,
    dribbble: siDribbble.path,
    behance: siBehance.path,
    discord: siDiscord.path,
    telegram: siTelegram.path,
};

/**
 * Reads the admin-managed `socialLinks` shared prop (M6 §6) — no more
 * hardcoded profile list. LinkedIn (and anything else with no accurate
 * mark in simple-icons) falls back to a text-initial badge, same pattern
 * established in M5.
 */
export function SocialLinks({ className = '' }: { className?: string }) {
    const { socialLinks } = usePage<{ socialLinks: SocialLink[] }>().props;

    if (socialLinks.length === 0) return null;

    return (
        <div className={`flex items-center gap-2 ${className}`}>
            {socialLinks.map((social) => {
                const path = social.icon ? ICON_PATHS[social.icon] : null;

                return (
                    <a
                        key={social.id}
                        href={social.url}
                        target="_blank"
                        rel="noopener noreferrer"
                        aria-label={social.label}
                        title={social.label}
                        className="neu-subtle flex h-9 w-9 items-center justify-center rounded-full bg-canvas text-dim transition-colors hover:text-ink"
                    >
                        {path ? (
                            <svg
                                viewBox="0 0 24 24"
                                fill="currentColor"
                                className="h-4 w-4"
                                aria-hidden="true"
                            >
                                <path d={path} />
                            </svg>
                        ) : (
                            <span className="font-mono text-[10px] font-semibold" aria-hidden="true">
                                {social.label.slice(0, 2)}
                            </span>
                        )}
                    </a>
                );
            })}
        </div>
    );
}
