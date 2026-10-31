import { Link, router, usePage } from '@inertiajs/react';
import * as DialogPrimitive from '@radix-ui/react-dialog';
import {
    ArrowRightLeft,
    BarChart3,
    Bell,
    Briefcase,
    Building2,
    ClipboardList,
    Cpu,
    FileText,
    FolderKanban,
    Gauge,
    Globe,
    HelpCircle,
    Home,
    Image as ImageIcon,
    Inbox,
    Layers,
    LayoutDashboard,
    LogOut,
    Mail,
    MessageSquare,
    MoreHorizontal,
    Moon,
    Newspaper,
    Quote,
    Search,
    Settings,
    Share2,
    ShoppingBag,
    Sun,
    Tag,
    Tags,
    User,
    UserCog,
    Users,
    X,
    type LucideIcon,
    SearchCheck,
} from 'lucide-react';
import { type ComponentType, type PropsWithChildren, useEffect, useState } from 'react';
import { BrandLogo } from '@/components/BrandLogo';
import { DemoBanner } from '@/components/DemoBanner';
import { Toaster } from '@/components/Toaster';
import { SearchPalette } from '@/components/portal/SearchPalette';
import { useTheme } from '@/lib/useTheme';
import { type SiteSetting } from '@/types/models';

// A single string, or any-of a list — Commerce is reachable by either
// `manage-products` or `manage-orders` (M11 §23), two permissions that
// happen to always be granted together today but are conceptually
// distinct capabilities.
type NavItem = { label: string; href: string; permission?: string | string[]; icon: LucideIcon };
type NavGroup = { label: string; items: NavItem[] };
type TabItem = { label: string; href: string; icon: ComponentType<{ size?: number }> };

const TOP_ITEM: NavItem = { label: 'Dashboard', href: '/portal', icon: LayoutDashboard };

// Grouped instead of one flat list (M7 §21), consolidated further in M10
// §6/§26 — every website-content system now sits behind a single
// "Website Manager" hub entry rather than five top-level items, and
// "Projects" here is the operational list (M9 workspace), distinct from
// "Portfolio" below (the manage-website-gated case-study/CMS editor).
// Every item still carries an explicit `permission` (M8 §47) so a role
// only ever sees what it can actually open.
const NAV_GROUPS: NavGroup[] = [
    {
        label: 'Workspace',
        items: [
            // No `permission` — every staff role has work assigned to them,
            // including Developer, who holds none of the permissions below
            // (M9 §4/§13).
            { label: 'My Work', href: '/portal/my-work', icon: Briefcase },
            { label: 'Clients', href: '/portal/admin/clients', permission: 'view-clients', icon: Users },
            { label: 'Team', href: '/portal/admin/team', permission: 'manage-users', icon: UserCog },
            {
                label: 'Projects',
                href: '/portal/admin/projects',
                permission: 'manage-all-projects',
                icon: FolderKanban,
            },
            { label: 'Inquiries', href: '/portal/admin/inquiries', permission: 'view-clients', icon: Inbox },
            {
                label: 'Requests',
                href: '/portal/admin/requests',
                permission: 'manage-all-projects',
                icon: MessageSquare,
            },
        ],
    },
    {
        label: 'Business',
        items: [
            {
                label: 'Analytics',
                href: '/portal/admin/analytics',
                permission: 'view-analytics',
                icon: BarChart3,
            },
            {
                label: 'Commerce',
                href: '/portal/admin/commerce',
                permission: ['manage-products', 'manage-orders'],
                icon: ShoppingBag,
            },
            {
                label: 'Services',
                href: '/portal/admin/website/services',
                permission: 'manage-website',
                icon: Layers,
            },
            { label: 'Pricing', href: '/portal/admin/pricing', permission: 'manage-website', icon: Tag },
            {
                label: 'Testimonials',
                href: '/portal/admin/website/testimonials',
                permission: 'manage-website',
                icon: Quote,
            },
            {
                label: 'FAQs',
                href: '/portal/admin/website/faqs',
                permission: 'manage-website',
                icon: HelpCircle,
            },
            {
                label: 'Project categories',
                href: '/portal/admin/website/project-categories',
                permission: 'manage-website',
                icon: Tags,
            },
        ],
    },
    {
        label: 'Content',
        items: [
            {
                label: 'Blog',
                href: '/portal/admin/blog',
                permission: 'manage-website',
                icon: Newspaper,
            },
            {
                label: 'Pages',
                href: '/portal/admin/pages',
                permission: 'manage-website',
                icon: FileText,
            },
            {
                label: 'Forms',
                href: '/portal/admin/forms',
                permission: 'manage-website',
                icon: ClipboardList,
            },
            {
                label: 'Portfolio',
                href: '/portal/admin/website/projects',
                permission: 'manage-website',
                icon: Building2,
            },
            { label: 'Media', href: '/portal/admin/media', permission: 'manage-website', icon: ImageIcon },
            {
                label: 'Technologies',
                href: '/portal/admin/website/technologies',
                permission: 'manage-website',
                icon: Cpu,
            },
        ],
    },
    {
        label: 'Website',
        items: [
            {
                label: 'Website Manager',
                href: '/portal/admin/website-manager',
                permission: 'manage-website',
                icon: Globe,
            },
            {
                label: 'SEO & AI search',
                href: '/portal/admin/seo',
                permission: 'manage-settings',
                icon: SearchCheck,
            },
        ],
    },
    {
        label: 'Communications',
        items: [
            {
                label: 'Communications',
                href: '/portal/admin/communications',
                permission: 'manage-communications',
                icon: Mail,
            },
        ],
    },
    {
        label: 'Platform',
        items: [
            {
                label: 'Platform',
                href: '/portal/admin/platform',
                permission: 'manage-settings',
                icon: Gauge,
            },
        ],
    },
    {
        label: 'Account',
        items: [{ label: 'Profile', href: '/portal/profile', icon: User }],
    },
];

// NexxBuild navigation (headless mode, config/cms.php). Only pages listed in
// App\Support\Cms\Modules exist; everything else in the copied KMD nav is gone, not just hidden.
const CMS_NAV_GROUPS: NavGroup[] = [
    {
        label: 'Content',
        items: [
            {
                label: 'Services',
                href: '/portal/admin/website/services',
                permission: 'manage-website',
                icon: Layers,
            },
            {
                label: 'Portfolio',
                href: '/portal/admin/website/projects',
                permission: 'manage-website',
                icon: FolderKanban,
            },
            {
                label: 'Technologies',
                href: '/portal/admin/website/technologies',
                permission: 'manage-website',
                icon: Cpu,
            },
            {
                label: 'FAQs',
                href: '/portal/admin/website/faqs',
                permission: 'manage-website',
                icon: HelpCircle,
            },
            {
                label: 'Testimonials',
                href: '/portal/admin/website/testimonials',
                permission: 'manage-website',
                icon: Quote,
            },
            {
                label: 'Project categories',
                href: '/portal/admin/website/project-categories',
                permission: 'manage-website',
                icon: Tags,
            },
        ],
    },
    {
        label: 'Site',
        items: [
            {
                label: 'Navigation',
                href: '/portal/admin/navigation',
                permission: 'manage-settings',
                icon: Globe,
            },
            { label: 'Media', href: '/portal/admin/media', permission: 'manage-website', icon: ImageIcon },
            {
                label: 'Redirects',
                href: '/portal/admin/redirects',
                permission: 'manage-website',
                icon: ArrowRightLeft,
            },
            {
                label: 'SEO & AI search',
                href: '/portal/admin/seo',
                permission: 'manage-settings',
                icon: SearchCheck,
            },
            {
                label: 'Social links',
                href: '/portal/admin/settings/social-links',
                permission: 'manage-settings',
                icon: Share2,
            },
            {
                label: 'Site settings',
                href: '/portal/admin/settings',
                permission: 'manage-settings',
                icon: Settings,
            },
        ],
    },
    {
        label: 'Access',
        items: [
            { label: 'Team', href: '/portal/admin/team', permission: 'manage-users', icon: UserCog },
            {
                label: 'Sign-in email',
                href: '/portal/admin/communications',
                permission: 'manage-communications',
                icon: Mail,
            },
        ],
    },
    {
        label: 'Account',
        items: [{ label: 'Profile', href: '/portal/profile', icon: User }],
    },
];

// The client-facing nav (M8 §5) is a completely different, much smaller
// set — a client should never see admin-shaped groups even if some group
// ends up with only one item once permission-filtered.
const CLIENT_NAV_GROUPS: NavGroup[] = [
    {
        label: 'Workspace',
        items: [{ label: 'Projects', href: '/portal/projects', icon: Briefcase }],
    },
    {
        label: 'Support',
        items: [{ label: 'Requests', href: '/portal/requests', icon: MessageSquare }],
    },
    {
        label: 'Account',
        items: [
            { label: 'My Orders', href: '/portal/orders', icon: ShoppingBag },
            { label: 'Profile', href: '/portal/profile', icon: User },
        ],
    },
];

// Mobile-app-style bottom tab bar — a hamburger+drawer reads as
// "website," a fixed icon tab bar reads as "app," which is the point for
// both audiences (M9 follow-up: staff mobile nav should match the client
// portal's pattern instead of a hamburger).
const CLIENT_TAB_ITEMS: TabItem[] = [
    { label: 'Home', href: '/portal', icon: Home },
    { label: 'Projects', href: '/portal/projects', icon: Briefcase },
    { label: 'Requests', href: '/portal/requests', icon: MessageSquare },
    { label: 'Orders', href: '/portal/orders', icon: ShoppingBag },
    { label: 'Profile', href: '/portal/profile', icon: User },
];

function NavLink({ item, active, onNavigate }: { item: NavItem; active: boolean; onNavigate?: () => void }) {
    const Icon = item.icon;

    return (
        <Link
            href={item.href}
            onClick={onNavigate}
            aria-current={active ? 'page' : undefined}
            className={`flex items-center gap-2.5 rounded-md px-3 py-2 text-sm font-medium transition-colors ${
                active ? 'bg-canvas text-ink' : 'text-muted hover:bg-canvas hover:text-ink'
            }`}
        >
            <Icon size={16} className="shrink-0" />
            {item.label}
        </Link>
    );
}

function NavLinks({ onNavigate }: { onNavigate?: () => void }) {
    const { url, props } = usePage<{
        auth: { permissions?: string[]; roles?: string[] };
        headless?: boolean;
    }>();
    const permissions = props.auth.permissions ?? [];
    const isClient = props.auth.roles?.includes('Client') ?? false;
    const isActive = (href: string) => url === href || url.startsWith(`${href}/`);
    const groups = isClient ? CLIENT_NAV_GROUPS : props.headless ? CMS_NAV_GROUPS : NAV_GROUPS;
    const hasPermission = (required?: string | string[]) => {
        if (!required) return true;
        const list = Array.isArray(required) ? required : [required];
        return list.some((permission) => permissions.includes(permission));
    };

    return (
        <nav aria-label="Primary" className="flex flex-1 flex-col gap-5">
            <div className="flex flex-col gap-1">
                <NavLink item={TOP_ITEM} active={isActive(TOP_ITEM.href)} onNavigate={onNavigate} />
            </div>
            {groups.map((group) => {
                const items = group.items.filter((item) => hasPermission(item.permission));
                if (items.length === 0) return null;

                return (
                    <div key={group.label} className="flex flex-col gap-1">
                        <p className="px-3 text-[11px] font-semibold uppercase tracking-wider text-dim">
                            {group.label}
                        </p>
                        {items.map((item) => (
                            <NavLink
                                key={item.label}
                                item={item}
                                active={isActive(item.href)}
                                onNavigate={onNavigate}
                            />
                        ))}
                    </div>
                );
            })}
        </nav>
    );
}

/**
 * Desktop header for the client portal — search/notifications/theme/logout
 * live here, in the header row above the content, not pinned to the
 * bottom of the sidebar. Matches AdminHeader's placement/pattern for
 * staff (one consistent "icon actions live in the header" rule across
 * both audiences); hidden below md since ClientMobileTopBar already
 * covers the same actions there.
 */
function ClientDesktopHeader({ onSearchClick }: { onSearchClick: () => void }) {
    const { theme, toggleTheme } = useTheme();
    const { url, props } = usePage<{ auth: { unreadNotifications?: number } }>();
    const unread = props.auth.unreadNotifications ?? 0;
    const notificationsActive = url === '/portal/notifications';

    return (
        <div className="sticky top-0 z-40 hidden items-center border-b border-divider bg-surface px-6 py-3 print:hidden md:flex">
            <div className="ml-auto flex items-center gap-1">
                <button
                    type="button"
                    onClick={onSearchClick}
                    aria-label="Search"
                    className="flex h-10 w-10 items-center justify-center rounded-full text-ink hover:bg-canvas"
                >
                    <Search size={18} />
                </button>
                <Link
                    href="/portal/notifications"
                    aria-label={unread > 0 ? `Notifications (${unread} unread)` : 'Notifications'}
                    className={`relative flex h-10 w-10 items-center justify-center rounded-full text-ink hover:bg-canvas ${notificationsActive ? 'bg-canvas' : ''}`}
                >
                    <Bell size={18} />
                    {unread > 0 && <span className="absolute right-2 top-2 h-2 w-2 rounded-full bg-accent" />}
                </Link>
                <button
                    type="button"
                    onClick={toggleTheme}
                    aria-label={theme === 'dark' ? 'Switch to light theme' : 'Switch to dark theme'}
                    className="flex h-10 w-10 items-center justify-center rounded-full text-ink hover:bg-canvas"
                >
                    {theme === 'dark' ? <Sun size={18} /> : <Moon size={18} />}
                </button>
                <button
                    type="button"
                    onClick={() => router.post('/logout')}
                    aria-label="Sign out"
                    className="flex h-10 w-10 items-center justify-center rounded-full text-ink hover:bg-canvas"
                >
                    <LogOut size={18} />
                </button>
            </div>
        </div>
    );
}

/**
 * A dedicated left-side drawer, not the centered-modal DialogContent used
 * elsewhere — Radix's primitives directly for the sizing/position this
 * needs, but the same focus-trap/Escape/ARIA behavior (M6 §12). Navigation
 * only now — account actions live in AdminHeader instead, so they stay
 * reachable without opening the drawer.
 */
function MobileDrawer({ open, onOpenChange }: { open: boolean; onOpenChange: (open: boolean) => void }) {
    return (
        <DialogPrimitive.Root open={open} onOpenChange={onOpenChange}>
            <DialogPrimitive.Portal>
                <DialogPrimitive.Overlay className="fixed inset-0 z-50 bg-black/50 transition-opacity duration-200 data-[state=closed]:opacity-0 data-[state=open]:opacity-100 motion-reduce:transition-none" />
                <DialogPrimitive.Content
                    className="fixed inset-y-0 left-0 z-50 flex h-full w-[280px] max-w-[85vw] flex-col border-r border-divider bg-surface p-5 transition-transform duration-200 ease-out data-[state=closed]:-translate-x-full data-[state=open]:translate-x-0 focus-visible:outline-none motion-reduce:transition-none"
                    aria-describedby={undefined}
                >
                    <div className="mb-6 flex items-center justify-between">
                        <DialogPrimitive.Title asChild>
                            <Link
                                href="/portal"
                                onClick={() => onOpenChange(false)}
                                className="font-display text-sm font-semibold tracking-wide"
                            >
                                <BrandLogo />
                            </Link>
                        </DialogPrimitive.Title>
                        <DialogPrimitive.Close
                            aria-label="Close navigation"
                            className="flex h-9 w-9 items-center justify-center rounded-full text-dim hover:bg-canvas hover:text-ink focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-accent"
                        >
                            <X size={16} />
                        </DialogPrimitive.Close>
                    </div>
                    <NavLinks onNavigate={() => onOpenChange(false)} />
                </DialogPrimitive.Content>
            </DialogPrimitive.Portal>
        </DialogPrimitive.Root>
    );
}

/**
 * Top header for staff — notifications/theme/logout live here instead of
 * pinned to the bottom of the sidebar, the conventional top-right-icons
 * pattern. No hamburger and no Profile icon here (M9 follow-up) — mobile
 * navigation, including Profile, moves to AdminBottomTabBar below so
 * there's exactly one way to reach each destination on a given
 * breakpoint, not the header and the tab bar both offering it. Visible at
 * every breakpoint; the brand on the left only shows below md, since the
 * sidebar carries it from there.
 */
function AdminHeader({ onSearchClick }: { onSearchClick: () => void }) {
    const { theme, toggleTheme } = useTheme();
    const { props, url } = usePage<{
        siteSettings: SiteSetting;
        auth: { unreadNotifications?: number };
    }>();
    const unread = props.auth.unreadNotifications ?? 0;
    const notificationsActive = url === '/portal/notifications';

    return (
        <div className="sticky top-0 z-40 flex items-center border-b border-divider bg-surface px-4 py-3 print:hidden md:px-6">
            <Link href="/portal" className="font-display text-sm font-semibold tracking-wide md:hidden">
                <BrandLogo />
            </Link>
            <div className="ml-auto flex items-center gap-1">
                <button
                    type="button"
                    onClick={onSearchClick}
                    aria-label="Search"
                    className="flex h-10 w-10 items-center justify-center rounded-full text-ink hover:bg-canvas"
                >
                    <Search size={18} />
                </button>
                <Link
                    href="/portal/notifications"
                    aria-label={unread > 0 ? `Notifications (${unread} unread)` : 'Notifications'}
                    className={`relative flex h-10 w-10 items-center justify-center rounded-full text-ink hover:bg-canvas ${notificationsActive ? 'bg-canvas' : ''}`}
                >
                    <Bell size={18} />
                    {unread > 0 && <span className="absolute right-2 top-2 h-2 w-2 rounded-full bg-accent" />}
                </Link>
                <button
                    type="button"
                    onClick={toggleTheme}
                    aria-label={theme === 'dark' ? 'Switch to light theme' : 'Switch to dark theme'}
                    className="flex h-10 w-10 items-center justify-center rounded-full text-ink hover:bg-canvas"
                >
                    {theme === 'dark' ? <Sun size={18} /> : <Moon size={18} />}
                </button>
                <button
                    type="button"
                    onClick={() => router.post('/logout')}
                    aria-label="Sign out"
                    className="flex h-10 w-10 items-center justify-center rounded-full text-ink hover:bg-canvas"
                >
                    <LogOut size={18} />
                </button>
            </div>
        </div>
    );
}

/**
 * Staff mobile nav, matching the client portal's bottom-tab pattern
 * instead of a hamburger (M9 follow-up). Only three destinations are
 * fixed link icons — Dashboard, My Work, Profile, the ones every staff
 * role has regardless of permission — "More" opens the same
 * permission-filtered grouped nav that a hamburger used to reveal, via
 * the existing MobileDrawer, so nothing reachable on desktop becomes
 * unreachable on mobile (M9 §15).
 */
/**
 * NexxBuild header (headless mode): brand on small screens, theme switch and sign out. Global
 * search and the notification bell belong to KMD modules that do not exist here.
 */
function CmsHeader() {
    const { theme, toggleTheme } = useTheme();

    return (
        <div className="sticky top-0 z-40 flex items-center border-b border-divider bg-surface px-4 py-3 print:hidden md:px-6">
            <Link href="/portal" className="md:hidden" aria-label="NexxBuild dashboard">
                <BrandLogo className="h-6 w-auto" />
            </Link>
            <div className="ml-auto flex items-center gap-1">
                <button
                    type="button"
                    onClick={toggleTheme}
                    aria-label={theme === 'dark' ? 'Switch to light theme' : 'Switch to dark theme'}
                    className="flex h-10 w-10 items-center justify-center rounded-full text-ink hover:bg-canvas"
                >
                    {theme === 'dark' ? <Sun size={18} /> : <Moon size={18} />}
                </button>
                <button
                    type="button"
                    onClick={() => router.post('/logout')}
                    aria-label="Sign out"
                    className="flex h-10 w-10 items-center justify-center rounded-full text-ink hover:bg-canvas"
                >
                    <LogOut size={18} />
                </button>
            </div>
        </div>
    );
}

function AdminBottomTabBar({ onMoreClick }: { onMoreClick: () => void }) {
    const { url, props } = usePage<{ headless?: boolean }>();
    const second = props.headless
        ? { href: '/portal/admin/website/services', label: 'Services', Icon: Layers }
        : { href: '/portal/my-work', label: 'My Work', Icon: Briefcase };
    const isActive = (href: string) =>
        href === '/portal' ? url === '/portal' : url === href || url.startsWith(`${href}/`);

    const tabClasses = (active: boolean) =>
        `flex flex-1 flex-col items-center gap-1 py-2.5 text-[11px] font-medium transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-accent ${
            active ? 'text-accent' : 'text-dim hover:text-ink'
        }`;

    return (
        <nav
            aria-label="Primary"
            className="fixed inset-x-0 bottom-0 z-40 flex border-t border-divider bg-surface pb-[env(safe-area-inset-bottom)] print:hidden md:hidden"
        >
            <Link
                href="/portal"
                aria-current={isActive('/portal') ? 'page' : undefined}
                className={tabClasses(isActive('/portal'))}
            >
                <Home size={20} />
                Dashboard
            </Link>
            <Link
                href={second.href}
                aria-current={isActive(second.href) ? 'page' : undefined}
                className={tabClasses(isActive(second.href))}
            >
                <second.Icon size={20} />
                {second.label}
            </Link>
            <button type="button" onClick={onMoreClick} className={tabClasses(false)}>
                <MoreHorizontal size={20} />
                More
            </button>
            <Link
                href="/portal/profile"
                aria-current={isActive('/portal/profile') ? 'page' : undefined}
                className={tabClasses(isActive('/portal/profile'))}
            >
                <User size={20} />
                Profile
            </Link>
        </nav>
    );
}

/**
 * Icons-only action row for the client's mobile top bar — bell, theme,
 * sign out, all reachable without opening anything (M8 follow-up: "action
 * buttons at the top in mobile mode").
 */
function ClientMobileTopBar({ onSearchClick }: { onSearchClick: () => void }) {
    const { theme, toggleTheme } = useTheme();
    const { props, url } = usePage<{
        siteSettings: SiteSetting;
        auth: { unreadNotifications?: number };
    }>();
    const unread = props.auth.unreadNotifications ?? 0;
    const notificationsActive = url === '/portal/notifications';

    return (
        <div className="sticky top-0 z-40 flex items-center justify-between border-b border-divider bg-surface px-4 py-3 print:hidden md:hidden">
            <Link href="/portal" className="font-display text-sm font-semibold tracking-wide">
                <BrandLogo />
            </Link>
            <div className="flex items-center gap-1">
                <button
                    type="button"
                    onClick={onSearchClick}
                    aria-label="Search"
                    className="flex h-10 w-10 items-center justify-center rounded-full text-ink hover:bg-canvas"
                >
                    <Search size={18} />
                </button>
                <Link
                    href="/portal/notifications"
                    aria-label={unread > 0 ? `Notifications (${unread} unread)` : 'Notifications'}
                    className={`relative flex h-10 w-10 items-center justify-center rounded-full text-ink hover:bg-canvas ${notificationsActive ? 'bg-canvas' : ''}`}
                >
                    <Bell size={18} />
                    {unread > 0 && <span className="absolute right-2 top-2 h-2 w-2 rounded-full bg-accent" />}
                </Link>
                <button
                    type="button"
                    onClick={toggleTheme}
                    aria-label={theme === 'dark' ? 'Switch to light theme' : 'Switch to dark theme'}
                    className="flex h-10 w-10 items-center justify-center rounded-full text-ink hover:bg-canvas"
                >
                    {theme === 'dark' ? <Sun size={18} /> : <Moon size={18} />}
                </button>
                <button
                    type="button"
                    onClick={() => router.post('/logout')}
                    aria-label="Sign out"
                    className="flex h-10 w-10 items-center justify-center rounded-full text-ink hover:bg-canvas"
                >
                    <LogOut size={18} />
                </button>
            </div>
        </div>
    );
}

/**
 * Fixed bottom icon tab bar — the client-portal mobile-app pattern
 * requested in place of a hamburger menu. Four destinations max, on
 * purpose: this is meant to be scanned, not read.
 */
function ClientBottomTabBar() {
    const { url } = usePage();
    const isActive = (href: string) =>
        href === '/portal' ? url === '/portal' : url === href || url.startsWith(`${href}/`);

    return (
        <nav
            aria-label="Primary"
            className="fixed inset-x-0 bottom-0 z-40 flex border-t border-divider bg-surface pb-[env(safe-area-inset-bottom)] print:hidden md:hidden"
        >
            {CLIENT_TAB_ITEMS.map((item) => {
                const Icon = item.icon;
                const active = isActive(item.href);

                return (
                    <Link
                        key={item.href}
                        href={item.href}
                        aria-current={active ? 'page' : undefined}
                        className={`flex flex-1 flex-col items-center gap-1 py-2.5 text-[11px] font-medium transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-accent ${
                            active ? 'text-accent' : 'text-dim hover:text-ink'
                        }`}
                    >
                        <Icon size={20} />
                        {item.label}
                    </Link>
                );
            })}
        </nav>
    );
}

export default function PortalLayout({ children }: PropsWithChildren) {
    const [drawerOpen, setDrawerOpen] = useState(false);
    const [searchOpen, setSearchOpen] = useState(false);
    const headless = usePage<{ headless?: boolean }>().props.headless ?? false;
    const isClient = usePage<{ auth: { roles?: string[] } }>().props.auth.roles?.includes('Client') ?? false;

    // Cmd/Ctrl+K opens search from anywhere in the portal, staff or client
    // (M12.1) — the same shortcut either audience already expects from
    // every other tool they use day to day.
    useEffect(() => {
        function onKeyDown(e: KeyboardEvent) {
            if (!headless && (e.metaKey || e.ctrlKey) && e.key === 'k') {
                e.preventDefault();
                setSearchOpen(true);
            }
        }
        window.addEventListener('keydown', onKeyDown);
        return () => window.removeEventListener('keydown', onKeyDown);
    }, [headless]);

    if (isClient) {
        return (
            <div className="flex h-screen flex-col overflow-hidden bg-canvas text-ink print:h-auto print:overflow-visible print:bg-white print:text-black">
                <DemoBanner />
                <div className="min-h-0 min-w-0 flex-1 overflow-hidden md:grid md:grid-cols-[240px_1fr]">
                    <ClientMobileTopBar onSearchClick={() => setSearchOpen(true)} />
                    <ClientBottomTabBar />

                    {/* Sticky, independently scrolling: the sidebar's own nav list can
                        outgrow the viewport without taking the content area along with it. */}
                    <aside className="scrollbar-hide hidden min-h-0 overflow-y-auto border-r border-divider bg-surface p-5 md:flex md:flex-col print:hidden">
                        <Link
                            href="/portal"
                            className="mb-8 font-display text-sm font-semibold tracking-wide"
                        >
                            <BrandLogo />
                        </Link>
                        <NavLinks />
                    </aside>

                    <div className="flex min-h-0 min-w-0 flex-col overflow-hidden">
                        <ClientDesktopHeader onSearchClick={() => setSearchOpen(true)} />
                        <main className="scrollbar-hide min-h-0 min-w-0 flex-1 overflow-y-auto overflow-x-hidden p-4 pb-24 sm:p-6 md:pb-6 print:p-0">
                            {children}
                        </main>
                    </div>
                </div>

                <SearchPalette open={searchOpen} onOpenChange={setSearchOpen} />
                <Toaster />
            </div>
        );
    }

    return (
        <div className="flex h-screen flex-col overflow-hidden bg-canvas text-ink print:h-auto print:overflow-visible print:bg-white print:text-black">
            <DemoBanner />
            <div className="min-h-0 min-w-0 flex-1 overflow-hidden md:grid md:grid-cols-[240px_1fr]">
                {/* Sticky, independently scrolling — see the client branch above. */}
                <aside className="scrollbar-hide hidden min-h-0 overflow-y-auto border-r border-divider bg-surface p-5 md:flex md:flex-col print:hidden">
                    <Link href="/portal" className="mb-8 font-display text-sm font-semibold tracking-wide">
                        <BrandLogo />
                    </Link>
                    <NavLinks />
                </aside>

                <div className="flex min-h-0 min-w-0 flex-col overflow-hidden">
                    {headless ? <CmsHeader /> : <AdminHeader onSearchClick={() => setSearchOpen(true)} />}
                    <AdminBottomTabBar onMoreClick={() => setDrawerOpen(true)} />
                    <MobileDrawer open={drawerOpen} onOpenChange={setDrawerOpen} />
                    <main className="scrollbar-hide min-h-0 min-w-0 flex-1 overflow-y-auto overflow-x-hidden p-4 pb-24 sm:p-6 md:pb-6 print:p-0">
                        {children}
                    </main>
                </div>
            </div>

            {!headless && <SearchPalette open={searchOpen} onOpenChange={setSearchOpen} />}
            <Toaster />
        </div>
    );
}
