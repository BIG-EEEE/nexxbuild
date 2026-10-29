import {
    Compass,
    GitMerge,
    Globe,
    Layers,
    MessageSquare,
    Package,
    Shield,
    Sparkles,
    Users,
    Zap,
    type LucideIcon,
} from 'lucide-react';
import { Reveal } from '@/components/marketing/Reveal';
import { type TrustItem } from '@/types/models';

const ICONS: Record<string, LucideIcon> = {
    Package,
    Globe,
    Layers,
    GitMerge,
    Zap,
    Shield,
    Users,
    Sparkles,
    Compass,
    MessageSquare,
};

/**
 * Proof points are admin-managed TrustItem rows now (M6 §5), not a
 * hardcoded array — empty state matches the rest of the site's honest
 * "don't render a fake placeholder" convention.
 */
export function TrustSystem({
    items,
    heading,
    description,
}: {
    items: TrustItem[];
    heading?: string | null;
    description?: string | null;
}) {
    if (items.length === 0) return null;

    return (
        <section className="border-t border-divider">
            <div className="mx-auto lg:max-w-[85vw] px-5 py-20 lg:px-8 lg:py-28">
                <Reveal>
                    <div className="max-w-xl">
                        <h2 className="font-display text-3xl font-semibold tracking-tight sm:text-4xl">
                            {heading || 'Evidence, not adjectives'}
                        </h2>
                        {description && <p className="mt-3 text-muted">{description}</p>}
                    </div>
                </Reveal>

                <div className="mt-12 grid grid-cols-1 gap-x-10 gap-y-10 sm:grid-cols-2 lg:grid-cols-3">
                    {items.map((item, i) => {
                        const Icon = item.icon ? ICONS[item.icon] : null;
                        return (
                            <Reveal key={item.id} delay={i * 40}>
                                <div className="border-t border-divider pt-5">
                                    {Icon && <Icon size={18} className="text-accent" />}
                                    <p className="mt-3 font-semibold tracking-tight">{item.name}</p>
                                    <p className="mt-2 text-sm leading-relaxed text-muted">
                                        {item.description}
                                    </p>
                                </div>
                            </Reveal>
                        );
                    })}
                </div>
            </div>
        </section>
    );
}
