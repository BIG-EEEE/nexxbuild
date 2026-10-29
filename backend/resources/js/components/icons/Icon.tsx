import { createElement } from 'react';
import { Sparkles } from 'lucide-react';
import { resolveIcon } from '@/lib/icons';

interface IconProps {
    name: string | null | undefined;
    size?: number;
    className?: string;
    'aria-label'?: string;
}

/**
 * Resolves a stored icon key (e.g. "shield-check") to a lucide-react
 * component. Falls back to Sparkles for an unknown/legacy key so a bad
 * value never breaks rendering. Uses createElement rather than a JSX tag
 * on a dynamically-resolved variable — the latter trips
 * react-hooks/static-components even though the lookup itself is static
 * data (same reasoning the old per-feature ServiceIcon switch documented).
 */
export function Icon({ name, size, className, 'aria-label': ariaLabel }: IconProps) {
    const Resolved = resolveIcon(name) ?? Sparkles;
    return createElement(Resolved, {
        size,
        className,
        'aria-hidden': ariaLabel ? undefined : true,
        'aria-label': ariaLabel,
    });
}
