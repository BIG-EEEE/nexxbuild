import { Link, usePage } from '@inertiajs/react';
import { ArrowRight } from 'lucide-react';
import { SocialLinks } from '@/components/marketing/SocialLinks';
import { HostingerBadge } from '@/components/marketing/HostingerBadge';
import { type NavigationItem, type SiteSetting } from '@/types/models';

export function Footer() {
    const { props } = usePage<{ navigationItems: NavigationItem[]; siteSettings: SiteSetting }>();
    const footerLinks = props.navigationItems.filter((item) => item.group === 'footer');
    const settings = props.siteSettings;
    const copyright = settings.footer_copyright || `${settings.brand_name}. All rights reserved.`;

    return (
        <footer className="border-t border-divider">
            <div className="mx-auto lg:max-w-[85vw] px-5 py-16 lg:px-8">
                <div className="grid grid-cols-1 gap-12 sm:grid-cols-[1.4fr_1fr_1fr_1fr]">
                    <div>
                        <p className="font-display text-lg font-semibold tracking-wide">
                            {settings.brand_name.toUpperCase()}
                        </p>
                        {settings.footer_text && (
                            <p className="mt-3 max-w-xs text-sm leading-relaxed text-muted">
                                {settings.footer_text}
                            </p>
                        )}
                        {settings.contact_email && (
                            <a
                                href={`mailto:${settings.contact_email}`}
                                className="mt-4 inline-block text-sm font-medium text-accent hover:underline"
                            >
                                {settings.contact_email}
                            </a>
                        )}
                        <SocialLinks className="mt-6" />
                    </div>

                    {footerLinks.length > 0 && (
                        <div>
                            <p className="text-xs font-semibold uppercase tracking-wider text-dim">Studio</p>
                            <ul className="mt-4 flex flex-col gap-2.5">
                                {footerLinks.map((link) => (
                                    <li key={link.label}>
                                        <Link
                                            href={link.href}
                                            target={link.open_in_new_tab ? '_blank' : undefined}
                                            rel={link.open_in_new_tab ? 'noopener noreferrer' : undefined}
                                            className="text-sm text-muted hover:text-ink"
                                        >
                                            {link.label}
                                        </Link>
                                    </li>
                                ))}
                            </ul>
                        </div>
                    )}

                    <div>
                        <p className="text-xs font-semibold uppercase tracking-wider text-dim">Platform</p>
                        <ul className="mt-4 flex flex-col gap-2.5">
                            <li>
                                <Link href="/status" className="text-sm text-muted hover:text-ink">
                                    System Status
                                </Link>
                            </li>
                        </ul>
                    </div>

                    <div>
                        <p className="text-xs font-semibold uppercase tracking-wider text-dim">
                            Have a project in mind?
                        </p>
                        <Link
                            href="/contact"
                            className="mt-4 inline-flex items-center gap-1.5 font-display text-lg font-semibold tracking-tight text-accent hover:underline"
                        >
                            Start a project
                            <ArrowRight size={16} />
                        </Link>

                        <div className="mt-8">
                            <p className="text-xs font-semibold uppercase tracking-wider text-dim">Trusted by</p>
                            <HostingerBadge className="mt-4" />
                        </div>
                    </div>
                </div>

                <div className="mt-16 flex flex-col gap-3 border-t border-divider pt-6 text-xs text-dim sm:flex-row sm:items-center sm:justify-between">
                    <div className="flex flex-col gap-1 sm:flex-row sm:items-center sm:gap-3">
                        <p>
                            © {new Date().getFullYear()} {copyright}
                        </p>
                        {settings.contact_location && <p>{settings.contact_location}</p>}
                    </div>
                    <Link href="/login" className="inline-flex items-center gap-1 text-dim hover:text-ink">
                        Access Portal
                        <ArrowRight size={12} />
                    </Link>
                </div>
            </div>

            <p
                aria-hidden="true"
                className="select-none overflow-hidden whitespace-nowrap px-5 pb-6 text-center font-display text-[9vw] font-semibold leading-none tracking-tight text-ink/[0.05] sm:text-[6.5vw] lg:text-[5vw]"
            >
                {settings.brand_name.toUpperCase()}
            </p>
        </footer>
    );
}
