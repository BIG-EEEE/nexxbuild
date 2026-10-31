import { type PropsWithChildren, useEffect, useRef, useState } from 'react';

/**
 * The one authored reveal pattern for the marketing site (animate skill:
 * "occasional" tier, purpose = explanation — each section reveals once per
 * view, never re-triggers). transform/opacity only, IntersectionObserver
 * fires once, prefers-reduced-motion drops the movement but keeps the
 * element visible (CSS handles this — see .reveal in app.css equivalent
 * utility classes below).
 */
export function Reveal({
    children,
    delay = 0,
    className = '',
    as: Tag = 'div',
}: PropsWithChildren<{
    delay?: number;
    className?: string;
    /** `li` when revealing list items, so the list keeps valid <ol>/<ul> > <li> structure. */
    as?: 'div' | 'li';
}>) {
    const ref = useRef<HTMLDivElement & HTMLLIElement>(null);
    const [visible, setVisible] = useState(false);

    useEffect(() => {
        const el = ref.current;
        if (!el) return;

        const observer = new IntersectionObserver(
            ([entry]) => {
                if (entry.isIntersecting) {
                    setVisible(true);
                    observer.disconnect();
                }
            },
            { threshold: 0.15 },
        );

        observer.observe(el);
        return () => observer.disconnect();
    }, []);

    return (
        <Tag
            ref={ref}
            className={`transition-[opacity,transform] duration-700 motion-reduce:transition-none ${
                visible ? 'translate-y-0 opacity-100' : 'translate-y-6 opacity-0 motion-reduce:opacity-100'
            } ${className}`}
            style={{
                transitionTimingFunction: 'var(--ease-out)',
                transitionDelay: visible ? `${delay}ms` : '0ms',
            }}
        >
            {children}
        </Tag>
    );
}
