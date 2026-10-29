import { Link } from '@inertiajs/react';
import { ArrowRight } from 'lucide-react';
import { Reveal } from '@/components/marketing/Reveal';

/**
 * An in-story CTA override — distinct from the CTA every case study always
 * ends with. Only renders where a project's story genuinely calls for an
 * earlier interruption; most projects won't use this block.
 */
export function CtaBlock({ content }: { content: Record<string, unknown> }) {
    const heading = typeof content.heading === 'string' ? content.heading : null;
    const action = typeof content.action === 'string' ? content.action : 'Start a project';

    if (!heading) return null;

    return (
        <Reveal>
            <div className="neu rounded-[20px] bg-surface px-8 py-10 text-center sm:px-12">
                <h3 className="font-display text-xl font-semibold tracking-tight sm:text-2xl">{heading}</h3>
                <Link
                    href="/contact"
                    className="mt-5 inline-flex items-center gap-2 font-display text-base font-semibold tracking-tight text-accent hover:underline"
                >
                    {action}
                    <ArrowRight size={16} />
                </Link>
            </div>
        </Reveal>
    );
}
