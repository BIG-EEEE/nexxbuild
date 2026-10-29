import { Link } from '@inertiajs/react';
import { type PropsWithChildren } from 'react';
import { ArrowLeft, Check } from 'lucide-react';
import { ThemeToggle } from '@/components/ThemeToggle';

// M18 §B — license verification moved first: nothing past it, including
// database setup, is reachable without a real, KMD-Platform-confirmed
// license. Order here is purely display; InstallController enforces the
// actual sequence server-side regardless of what this renders.
const STEPS = [
    { key: 'license', label: 'License' },
    { key: 'welcome', label: 'Requirements' },
    { key: 'database', label: 'Database' },
    { key: 'application', label: 'Application' },
    { key: 'admin', label: 'Super Admin' },
    { key: 'complete', label: 'Done' },
] as const;

/**
 * A standalone KMD-branded shell for the installer (M14) — deliberately
 * not PortalLayout pasted onto a setup page. No sidebar, no portal chrome;
 * just brand, step progress, and a centered card, the same restraint the
 * rest of the public site already uses.
 */
export function InstallLayout({
    step,
    title,
    description,
    backHref,
    children,
}: PropsWithChildren<{
    step: (typeof STEPS)[number]['key'];
    title: string;
    description?: string;
    /** Omit on steps where going back isn't safe to redo (e.g. Admin, which creates the account on submit). */
    backHref?: string;
}>) {
    const currentIndex = STEPS.findIndex((s) => s.key === step);

    return (
        <div className="min-h-screen bg-canvas text-ink">
            <div className="mx-auto flex min-h-screen w-full max-w-2xl flex-col px-5 py-10 sm:px-6 sm:py-16">
                <div className="relative mb-10 text-center">
                    <p className="font-display text-lg font-semibold tracking-wide">Kwesi Moore Digital</p>
                    <p className="mt-1 text-xs uppercase tracking-wider text-dim">Platform installer</p>
                    <ThemeToggle className="absolute right-0 top-0" />
                </div>

                <ol
                    className="mb-10 flex items-center justify-between gap-1"
                    aria-label="Installation progress"
                >
                    {STEPS.map((s, i) => (
                        <li key={s.key} className="flex flex-1 flex-col items-center gap-1.5">
                            <div
                                className={`flex h-7 w-7 shrink-0 items-center justify-center rounded-full text-[11px] font-semibold transition-all duration-300 ${
                                    i < currentIndex
                                        ? 'bg-accent text-accent-ink'
                                        : i === currentIndex
                                          ? 'scale-110 border-2 border-accent text-accent'
                                          : 'border border-divider text-dim'
                                }`}
                                aria-current={i === currentIndex ? 'step' : undefined}
                            >
                                {i < currentIndex ? <Check size={13} /> : i + 1}
                            </div>
                            <span
                                className={`hidden text-center text-[11px] sm:block ${i === currentIndex ? 'font-medium text-ink' : 'text-dim'}`}
                            >
                                {s.label}
                            </span>
                        </li>
                    ))}
                </ol>

                <div key={step} className="neu install-step-enter rounded-[20px] p-6 sm:p-9">
                    {backHref && (
                        <Link
                            href={backHref}
                            className="mb-4 inline-flex items-center gap-1.5 text-xs font-medium text-dim transition-colors hover:text-ink"
                        >
                            <ArrowLeft size={14} />
                            Back
                        </Link>
                    )}
                    <h1 className="font-display text-xl font-semibold tracking-tight sm:text-2xl">{title}</h1>
                    {description && <p className="mt-2 text-sm text-muted">{description}</p>}
                    <div className="mt-7">{children}</div>
                </div>
            </div>
        </div>
    );
}
