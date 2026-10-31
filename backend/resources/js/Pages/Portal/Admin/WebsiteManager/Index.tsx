import { Link } from '@inertiajs/react';
import {
    Activity,
    ArrowUpRight,
    Building2,
    Compass,
    Image as ImageIcon,
    KeyRound,
    LayoutTemplate,
    ShieldAlert,
    Share2,
    ShieldCheck,
    type LucideIcon,
} from 'lucide-react';
import PortalLayout from '@/Layouts/PortalLayout';

type Card = {
    label: string;
    description: string;
    href: string;
    icon: LucideIcon;
    visible: boolean;
};

/**
 * The M10 Website Manager hub — an information-architecture layer over
 * the existing M6 systems (M10 §7/§27), not a new CMS. Every card links
 * straight into a page that already exists and already enforces its own
 * permission; this hub just decides which cards are worth showing.
 */
export default function WebsiteManagerIndex({ canManageSettings }: { canManageSettings: boolean }) {
    const cards: Card[] = [
        {
            label: 'Brand & Site',
            description: 'Identity, contact details, SEO defaults and global site settings.',
            href: '/portal/admin/settings',
            icon: Building2,
            visible: canManageSettings,
        },
        {
            label: 'Homepage',
            description: 'Hero, featured work, trust, testimonials, FAQ, CTA and the scroller.',
            href: '/portal/admin/homepage',
            icon: LayoutTemplate,
            visible: canManageSettings,
        },
        {
            label: 'Navigation',
            description: 'Header and footer navigation links.',
            href: '/portal/admin/navigation',
            icon: Compass,
            visible: canManageSettings,
        },
        {
            label: 'Socials',
            description: 'Active social profiles shown across the site.',
            href: '/portal/admin/settings/social-links',
            icon: Share2,
            visible: canManageSettings,
        },
        {
            label: 'Trust & Proof',
            description: 'The proof points used throughout the marketing site.',
            href: '/portal/admin/trust-items',
            icon: ShieldCheck,
            visible: canManageSettings,
        },
        {
            label: 'Media',
            description: 'The central media library — images used across the site.',
            href: '/portal/admin/media',
            icon: ImageIcon,
            visible: true,
        },
        {
            label: 'System Status',
            description: 'Service health, uptime history, and incidents on the public status page.',
            href: '/portal/admin/status',
            icon: Activity,
            visible: canManageSettings,
        },
        {
            label: 'Google Sign-In',
            description: 'Let staff and clients sign in with an existing Google account.',
            href: '/portal/admin/settings/google-auth',
            icon: KeyRound,
            visible: canManageSettings,
        },
        {
            label: 'reCAPTCHA',
            description: 'Bot protection for the public contact form.',
            href: '/portal/admin/settings/recaptcha',
            icon: ShieldAlert,
            visible: canManageSettings,
        },
    ].filter((card) => card.visible);

    return (
        <PortalLayout>
            <h1 className="font-display text-2xl font-semibold tracking-tight">Website Manager</h1>
            <p className="mt-1 text-sm text-muted">
                Everything that shapes the public site, grouped in one place.
            </p>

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
