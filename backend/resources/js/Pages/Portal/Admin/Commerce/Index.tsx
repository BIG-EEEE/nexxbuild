import { Link } from '@inertiajs/react';
import { ArrowUpRight, CreditCard, Package, Receipt, type LucideIcon } from 'lucide-react';
import PortalLayout from '@/Layouts/PortalLayout';

type Card = {
    label: string;
    description: string;
    href: string;
    icon: LucideIcon;
    badge?: number;
    visible: boolean;
};

/**
 * The Commerce hub (M11 §4/§24) — mirrors the M10 Website Manager
 * pattern: an entry point, not a fourth top-level nav item per
 * destination. Every card links into its own permission-checked page.
 */
export default function CommerceIndex({
    canManageProducts,
    canManageOrders,
    canManageSettings,
    pendingOrdersCount,
}: {
    canManageProducts: boolean;
    canManageOrders: boolean;
    canManageSettings: boolean;
    pendingOrdersCount: number;
}) {
    const cards: Card[] = [
        {
            label: 'Products',
            description: 'Manage what KMD sells — catalogue, pricing, availability.',
            href: '/portal/admin/commerce/products',
            icon: Package,
            visible: canManageProducts,
        },
        {
            label: 'Orders',
            description: 'Every purchase, its payment status, and fulfilment state.',
            href: '/portal/admin/commerce/orders',
            icon: Receipt,
            badge: pendingOrdersCount,
            visible: canManageOrders,
        },
        {
            label: 'Payment settings',
            description: 'Configure the payment provider — keys, mode, currency.',
            href: '/portal/admin/commerce/payment-settings',
            icon: CreditCard,
            visible: canManageSettings,
        },
    ].filter((card) => card.visible);

    return (
        <PortalLayout>
            <h1 className="font-display text-2xl font-semibold tracking-tight">Commerce</h1>
            <p className="mt-1 text-sm text-muted">Products, orders and payments, in one place.</p>

            <div className="mt-8 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                {cards.map((card) => {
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
                                <div className="flex items-center gap-2">
                                    {Boolean(card.badge) && (
                                        <span className="rounded-full bg-accent/10 px-2 py-0.5 text-[11px] font-medium text-accent">
                                            {card.badge} pending
                                        </span>
                                    )}
                                    <ArrowUpRight
                                        size={16}
                                        className="text-dim opacity-0 transition-opacity group-hover:opacity-100"
                                    />
                                </div>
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
