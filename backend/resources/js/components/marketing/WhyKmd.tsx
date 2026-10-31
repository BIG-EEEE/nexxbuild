import { Compass, MessageSquare, Package, Shield, Sparkles, Users } from 'lucide-react';
import { Reveal } from '@/components/marketing/Reveal';

const PILLARS = [
    {
        icon: Compass,
        name: 'Design with purpose',
        description: 'Interfaces are designed around actual user journeys, not a trend.',
    },
    {
        icon: Shield,
        name: 'Engineering that lasts',
        description: 'The goal is maintainable systems, not fragile visual demos.',
    },
    {
        icon: Users,
        name: 'One studio, multiple disciplines',
        description: 'Design, development, WordPress, systems and optimization stay connected.',
    },
    {
        icon: Package,
        name: 'Product mindset',
        description: 'KMD builds its own tools, not only client projects — see Products & Software.',
    },
    {
        icon: Sparkles,
        name: 'Small enough to be hands-on',
        description:
            'Every project goes through the same person, start to finish — no account manager relay.',
    },
    {
        icon: MessageSquare,
        name: 'Clear communication',
        description: 'Scope, milestones and deliverables stay understandable, not buried in jargon.',
    },
];

export function WhyKmd() {
    return (
        <section className="border-t border-divider bg-surface/40">
            <div className="mx-auto lg:max-w-[85vw] px-5 py-20 lg:px-8 lg:py-28">
                <Reveal>
                    <div className="max-w-xl">
                        <h2 className="font-display text-3xl font-semibold tracking-tight sm:text-4xl">
                            Why work with KMD
                        </h2>
                    </div>
                </Reveal>

                <div className="mt-12 grid grid-cols-1 gap-x-10 gap-y-10 sm:grid-cols-2 lg:grid-cols-3">
                    {PILLARS.map((pillar, i) => {
                        const Icon = pillar.icon;
                        return (
                            <Reveal key={pillar.name} delay={i * 40}>
                                <div className="border-t border-divider pt-5">
                                    <Icon size={18} className="text-accent" />
                                    <p className="mt-3 font-semibold tracking-tight">{pillar.name}</p>
                                    <p className="mt-2 text-sm leading-relaxed text-muted">
                                        {pillar.description}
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
