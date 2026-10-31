import { Reveal } from '@/components/marketing/Reveal';
import { type Faq as FaqItem } from '@/types/models';

/**
 * Native <details>/<summary> — keyboard and screen-reader accessible with
 * zero ARIA wiring needed (the browser handles expanded state, focus, and
 * the disclosure semantics for free). No JS state, no motion library
 * dependency for something this simple.
 */
export function Faq({ items, className = '' }: { items: FaqItem[]; className?: string }) {
    if (items.length === 0) return null;

    return (
        <div className={`divide-y divide-divider border-t border-divider ${className}`}>
            {items.map((item, i) => (
                <Reveal key={item.id} delay={Math.min(i * 40, 200)}>
                    <details className="group py-5">
                        <summary className="flex cursor-pointer list-none items-center justify-between gap-4 font-display text-base font-semibold tracking-tight text-ink marker:content-none [&::-webkit-details-marker]:hidden">
                            {item.question}
                            <span
                                aria-hidden="true"
                                className="shrink-0 text-xl leading-none text-dim transition-transform duration-300 group-open:rotate-45"
                            >
                                +
                            </span>
                        </summary>
                        <p className="mt-3 max-w-2xl text-sm leading-relaxed text-muted">{item.answer}</p>
                    </details>
                </Reveal>
            ))}
        </div>
    );
}
