import { Compass, Handshake, Map, Pencil, Rocket, Sparkles, SquareCode, TrendingUp } from 'lucide-react';
import { type ComponentType } from 'react';
import { Reveal } from '@/components/marketing/Reveal';

const STEPS: { name: string; description: string; icon: ComponentType<{ size?: number }> }[] = [
    {
        name: 'Discover',
        description:
            'Understand the business, users, goals and constraints before anyone opens Figma or an IDE.',
        icon: Compass,
    },
    {
        name: 'Plan',
        description: 'Define information architecture, scope, functionality and the technical direction.',
        icon: Map,
    },
    {
        name: 'Design',
        description: 'Interfaces designed to be built, not reinterpreted by whoever picks up the file next.',
        icon: Pencil,
    },
    {
        name: 'Build',
        description: 'WordPress, Laravel, or React — whichever one the product actually calls for.',
        icon: SquareCode,
    },
    {
        name: 'Refine',
        description: 'Test, optimize, correct and polish before anything ships.',
        icon: Sparkles,
    },
    {
        name: 'Launch',
        description: 'Deployed and verified in production, ready for the final handover.',
        icon: Rocket,
    },
    {
        name: 'Hand-off',
        description:
            'Documentation, credentials and a walkthrough — nothing left as tribal knowledge only KMD has.',
        icon: Handshake,
    },
    {
        name: 'Grow',
        description:
            'Most client relationships outlast the first launch — ongoing optimization and maintenance.',
        icon: TrendingUp,
    },
];

export function Process() {
    return (
        <section className="border-t border-divider">
            <div className="mx-auto lg:max-w-[85vw] px-5 py-20 lg:px-8 lg:py-28">
                <Reveal>
                    <div className="max-w-xl">
                        <h2 className="font-display text-3xl font-semibold tracking-tight sm:text-4xl">
                            How we work
                        </h2>
                        <p className="mt-3 text-muted">
                            KMD&apos;s typical workflow — not every project follows exactly seven steps, but
                            this is the shape of most of them.
                        </p>
                    </div>
                </Reveal>

                {/* Mobile/tablet: the original vertical timeline — a 4-wide
                    card grid has nowhere to breathe below lg, so it stays a
                    single-column list here rather than reflowing awkwardly. */}
                {/* The connecting line is a pseudo-element: an <ol> may only contain <li>s. */}
                <ol className="relative mt-14 flex max-w-2xl flex-col before:absolute before:bottom-5 before:left-[15px] before:top-5 before:w-px before:bg-divider lg:hidden">
                    {STEPS.map((step, i) => (
                        <Reveal
                            as="li"
                            key={step.name}
                            delay={i * 50}
                            className="relative flex gap-5 pb-10 last:pb-0"
                        >
                            <span className="relative z-10 flex h-8 w-8 shrink-0 items-center justify-center rounded-full border border-divider bg-canvas font-mono text-xs text-muted">
                                {String(i + 1).padStart(2, '0')}
                            </span>
                            <div className="pt-1">
                                <p className="font-semibold tracking-tight">{step.name}</p>
                                <p className="mt-1.5 text-sm leading-relaxed text-muted">
                                    {step.description}
                                </p>
                            </div>
                        </Reveal>
                    ))}
                </ol>

                {/* Desktop: a 4x2 icon-card grid, connected by short lines
                    between cards in the same row — the sequence still reads
                    left-to-right, top-to-bottom, without a single narrow
                    column stranded in a wide section. */}
                <div className="mt-14 hidden lg:grid lg:grid-cols-4 lg:gap-x-10 lg:gap-y-10">
                    {STEPS.map((step, i) => {
                        const Icon = step.icon;
                        const hasRowConnector = i % 4 !== 3;

                        return (
                            <Reveal key={step.name} delay={i * 40} className="relative">
                                {hasRowConnector && (
                                    <div
                                        aria-hidden="true"
                                        className="absolute right-[-2.5rem] top-[2.375rem] h-px w-10 bg-divider"
                                    />
                                )}
                                <div className="neu flex h-full flex-col gap-4 rounded-[16px] p-6">
                                    <div className="flex items-center justify-between">
                                        <span className="flex h-11 w-11 items-center justify-center rounded-full bg-accent/10 text-accent">
                                            <Icon size={20} />
                                        </span>
                                        <span className="font-mono text-xs text-dim">
                                            {String(i + 1).padStart(2, '0')}
                                        </span>
                                    </div>
                                    <div>
                                        <p className="font-semibold tracking-tight">{step.name}</p>
                                        <p className="mt-1.5 text-sm leading-relaxed text-muted">
                                            {step.description}
                                        </p>
                                    </div>
                                </div>
                            </Reveal>
                        );
                    })}
                </div>
            </div>
        </section>
    );
}
