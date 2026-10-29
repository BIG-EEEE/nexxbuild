import { Link, usePage } from '@inertiajs/react';
import { Menu, Search, ShoppingCart, X } from 'lucide-react';
import { useEffect, useState } from 'react';
import { Button } from '@/components/ui/button';
import { SearchModal } from '@/components/marketing/SearchModal';
import { ThemeToggle } from '@/components/ThemeToggle';
import { HostingerBadge } from '@/components/marketing/HostingerBadge';
import { type NavigationItem, type SiteSetting } from '@/types/models';

export function Navigation() {
    const [drawerOpen, setDrawerOpen] = useState(false);
    const [scrolled, setScrolled] = useState(false);
    const [searchOpen, setSearchOpen] = useState(false);
    const { url, props } = usePage<{
        navigationItems: NavigationItem[];
        siteSettings: SiteSetting;
        cart: { count: number };
    }>();
    const navItems = props.navigationItems.filter((item) => item.group === 'primary');
    const cartCount = props.cart.count;
    const {
        brand_name: brandName,
        short_name: shortName,
        allow_theme_toggle: allowThemeToggle,
    } = props.siteSettings;

    useEffect(() => {
        const onScroll = () => setScrolled(window.scrollY > 24);
        onScroll();
        window.addEventListener('scroll', onScroll, { passive: true });
        return () => window.removeEventListener('scroll', onScroll);
    }, []);

    // Cmd/Ctrl+K opens search from anywhere on the public site — the same
    // shortcut expectation the portal's own search already sets (M12.1).
    useEffect(() => {
        function onKeyDown(e: KeyboardEvent) {
            if ((e.metaKey || e.ctrlKey) && e.key === 'k') {
                e.preventDefault();
                setSearchOpen(true);
            }
        }
        window.addEventListener('keydown', onKeyDown);
        return () => window.removeEventListener('keydown', onKeyDown);
    }, []);

    return (
        <>
            <div
                className={`sticky top-0 z-40 transition-[padding] duration-300 ease-out print:hidden ${scrolled ? 'px-4 pt-4 sm:px-6 sm:pt-5' : 'px-0 pt-0'}`}
            >
                <header
                    className={`neu-subtle mx-auto flex h-14 w-full items-center justify-between bg-canvas/80 pl-5 pr-2 backdrop-blur-md transition-[max-width,border-radius] duration-300 ease-out sm:pr-2.5 ${
                        scrolled
                            ? 'rounded-full lg:max-w-[60vw]'
                            : 'rounded-none border-x-0 border-t-0 lg:max-w-full'
                    }`}
                >
                    <Link href="/" className="font-display text-[15px] font-semibold tracking-tight">
                        <span className="sm:hidden">{shortName}</span>
                        <span className="hidden sm:inline">
                            {scrolled ? shortName : brandName.toUpperCase()}
                        </span>
                    </Link>

                    <nav aria-label="Primary" className="hidden items-center gap-1 md:flex">
                        {navItems.map((item) => {
                            const active =
                                url === item.href || (item.href !== '/' && url.startsWith(item.href));
                            return (
                                <Link
                                    key={item.label}
                                    href={item.href}
                                    target={item.open_in_new_tab ? '_blank' : undefined}
                                    rel={item.open_in_new_tab ? 'noopener noreferrer' : undefined}
                                    aria-current={active ? 'page' : undefined}
                                    className={`relative rounded-full px-3.5 py-2 text-[13px] font-medium transition-colors ${
                                        active ? 'text-ink' : 'text-muted hover:text-ink'
                                    }`}
                                >
                                    {item.label}
                                    {active && (
                                        <span
                                            aria-hidden="true"
                                            className="absolute inset-x-3.5 -bottom-0.5 h-px bg-accent"
                                        />
                                    )}
                                </Link>
                            );
                        })}
                    </nav>

                    <div className="flex items-center gap-1.5">
                        {allowThemeToggle && <ThemeToggle className="hidden md:inline-flex" />}
                        <button
                            type="button"
                            onClick={() => setSearchOpen(true)}
                            aria-label="Search"
                            className="hidden h-10 w-10 items-center justify-center rounded-full border border-divider text-ink transition-colors hover:bg-surface focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-accent md:inline-flex"
                        >
                            <Search size={16} />
                        </button>
                        <Link
                            href="/cart"
                            aria-label={cartCount > 0 ? `Cart (${cartCount} items)` : 'Cart'}
                            aria-current={url === '/cart' ? 'page' : undefined}
                            className={`relative inline-flex h-10 w-10 items-center justify-center rounded-full border border-divider text-ink transition-colors hover:bg-surface ${
                                url === '/cart' ? 'bg-surface' : ''
                            }`}
                        >
                            <ShoppingCart size={16} />
                            {cartCount > 0 && (
                                <span className="absolute -right-1 -top-1 flex h-4 min-w-4 items-center justify-center rounded-full bg-accent px-1 text-[10px] font-semibold text-accent-ink">
                                    {cartCount > 9 ? '9+' : cartCount}
                                </span>
                            )}
                        </Link>
                        <Button asChild size="sm" className="hidden rounded-full sm:inline-flex">
                            <Link href="/start-a-project">Start a project</Link>
                        </Button>
                        <button
                            type="button"
                            onClick={() => setDrawerOpen(true)}
                            aria-label="Open navigation"
                            className="inline-flex h-10 w-10 items-center justify-center rounded-full text-ink md:hidden"
                        >
                            <Menu size={18} />
                        </button>
                    </div>
                </header>
            </div>

            <div
                className={`fixed inset-0 z-50 md:hidden ${drawerOpen ? '' : 'pointer-events-none'}`}
                aria-hidden={!drawerOpen}
                // inert as well: aria-hidden alone leaves the closed drawer's
                // links and buttons reachable by Tab, invisible to the user.
                inert={!drawerOpen}
            >
                <div
                    className={`absolute inset-0 bg-black/50 transition-opacity duration-200 ease-out ${
                        drawerOpen ? 'opacity-100' : 'opacity-0'
                    }`}
                    onClick={() => setDrawerOpen(false)}
                />
                <div
                    // `h-dvh`, not `h-screen` (100vh) — on iOS Safari, 100vh
                    // is measured against the viewport with the address/tab
                    // bar collapsed, so a `position: fixed` + `transform`
                    // element sized to it paints past the bar's actual
                    // resting height. That strip (here, the orange CTA
                    // button's background) stays visibly stuck to the
                    // bottom of the screen after the drawer closes, until
                    // something forces a repaint. `dvh` tracks Safari's
                    // real visible viewport instead.
                    className={`absolute inset-x-0 top-0 flex h-dvh w-full flex-col overflow-y-auto bg-surface p-5 shadow-lg transition-transform duration-200 ease-out motion-reduce:transition-none ${
                        drawerOpen ? 'translate-y-0' : '-translate-y-full'
                    }`}
                >
                    <div className="flex items-center justify-between">
                        {allowThemeToggle && <ThemeToggle />}
                        <button
                            type="button"
                            onClick={() => setDrawerOpen(false)}
                            aria-label="Close navigation"
                            className="ml-auto inline-flex h-10 w-10 items-center justify-center rounded-full border border-divider text-ink"
                        >
                            <X size={18} />
                        </button>
                    </div>

                    <nav
                        aria-label="Mobile"
                        className="flex flex-1 flex-col items-center justify-center gap-3 text-center"
                    >
                        {navItems.map((item) => (
                            <Link
                                key={item.label}
                                href={item.href}
                                target={item.open_in_new_tab ? '_blank' : undefined}
                                rel={item.open_in_new_tab ? 'noopener noreferrer' : undefined}
                                onClick={() => setDrawerOpen(false)}
                                className="font-display text-3xl font-semibold tracking-tight text-ink transition-colors hover:text-accent"
                            >
                                {item.label}
                            </Link>
                        ))}
                        <button
                            type="button"
                            onClick={() => {
                                setDrawerOpen(false);
                                setSearchOpen(true);
                            }}
                            className="mt-4 flex items-center gap-2 text-lg font-medium text-muted transition-colors hover:text-ink"
                        >
                            <Search size={18} />
                            Search
                        </button>
                    </nav>

                    <Button asChild size="lg" className="justify-center">
                        <Link href="/start-a-project" onClick={() => setDrawerOpen(false)}>
                            Start a project
                        </Link>
                    </Button>
                    <HostingerBadge className="mx-auto mt-5" />
                </div>
            </div>

            <SearchModal open={searchOpen} onOpenChange={setSearchOpen} />
        </>
    );
}
