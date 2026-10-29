import { Link } from '@inertiajs/react';
import { ArrowRight } from 'lucide-react';
import { Reveal } from '@/components/marketing/Reveal';

const CTA_COPY: Record<string, { heading: string; action: string }> = {
    'websites-digital-experiences': { heading: 'Need a better website?', action: 'Start a website project' },
    ecommerce: { heading: 'Need an online store?', action: 'Start a store project' },
    'custom-systems': { heading: 'Need a custom system?', action: 'Discuss your workflow' },
    'wordpress-engineering': {
        heading: 'Have an existing WordPress site?',
        action: "Let's improve it",
    },
    'ui-ux-design': { heading: 'Need custom functionality?', action: "Tell us what you're building" },
    'performance-seo-growth': { heading: 'Site running slow?', action: 'Get a performance review' },
    'products-software': { heading: 'Have a product idea?', action: "Tell us what you're building" },
};

const DEFAULT_CTA = { heading: 'Ready to start?', action: 'Start a project' };

export function ServiceCta({ slug }: { slug: string }) {
    const { heading, action } = CTA_COPY[slug] ?? DEFAULT_CTA;

    return (
        <Reveal>
            <div className="neu mx-auto max-w-2xl rounded-[24px] bg-surface px-8 py-12 text-center sm:px-12">
                <h2 className="font-display text-2xl font-semibold tracking-tight sm:text-3xl">{heading}</h2>
                <Link
                    href="/contact"
                    className="mt-6 inline-flex items-center gap-2 font-display text-lg font-semibold tracking-tight text-accent hover:underline"
                >
                    {action}
                    <ArrowRight size={18} />
                </Link>
            </div>
        </Reveal>
    );
}
