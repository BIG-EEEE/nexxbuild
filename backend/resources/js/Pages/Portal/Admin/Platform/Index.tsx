import { Link } from '@inertiajs/react';
import { ArrowUpRight, Gauge, HeartPulse, KeyRound, type LucideIcon } from 'lucide-react';
import PortalLayout from '@/Layouts/PortalLayout';

type Card = {
    label: string;
    description: string;
    href: string;
    icon: LucideIcon;
};

const CARDS: Card[] = [
    {
        label: 'Readiness',
        description: 'Everything that should be configured before this deployment goes live.',
        href: '/portal/admin/platform/readiness',
        icon: Gauge,
    },
    {
        label: 'System health',
        description: 'Live checks of the database, storage, cache, queue, and scheduler.',
        href: '/portal/admin/platform/health',
        icon: HeartPulse,
    },
    {
        label: 'License',
        description: 'Record the license key and purchase details for this deployment.',
        href: '/portal/admin/platform/license',
        icon: KeyRound,
    },
];

export default function PlatformIndex({ isReady, isActivated }: { isReady: boolean; isActivated: boolean }) {
    return (
        <PortalLayout>
            <h1 className="font-display text-2xl font-semibold tracking-tight">Platform</h1>
            <p className="mt-1 text-sm text-muted">
                Readiness, live health, and license — for this deployment.
            </p>

            {!isActivated && (
                <div className="mt-6 flex flex-wrap items-center justify-between gap-3 rounded-[14px] border border-amber-500/30 bg-amber-500/10 p-4">
                    <p className="text-sm text-amber-700 dark:text-amber-300">
                        {isReady
                            ? 'Every readiness check passes. Review and activate the platform when ready.'
                            : 'This deployment has not been activated yet — review the readiness checklist first.'}
                    </p>
                    <Link
                        href="/portal/admin/platform/readiness"
                        className="shrink-0 text-sm font-medium text-amber-700 hover:underline dark:text-amber-300"
                    >
                        View readiness
                    </Link>
                </div>
            )}

            <div className="mt-8 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                {CARDS.map((card) => {
                    const Icon = card.icon;

                    return (
                        <Link
                            key={card.label}
                            href={card.href}
                            className="group neu flex flex-col gap-4 rounded-[16px] p-6 transition-colors hover:bg-surface/60"
                        >
                            <div className="flex items-center justify-between">
                                <span className="flex h-11 w-11 items-center justify-center rounded-full bg-accent/10 text-accent">
                                    <Icon size={20} />
                                </span>
                                <ArrowUpRight
                                    size={16}
                                    className="text-dim opacity-0 transition-opacity group-hover:opacity-100"
                                />
                            </div>
                            <div>
                                <p className="font-semibold tracking-tight">{card.label}</p>
                                <p className="mt-1.5 text-sm text-muted">{card.description}</p>
                            </div>
                        </Link>
                    );
                })}
            </div>
        </PortalLayout>
    );
}
