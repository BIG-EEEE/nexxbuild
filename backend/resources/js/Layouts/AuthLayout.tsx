import { Link } from '@inertiajs/react';
import { type PropsWithChildren } from 'react';
import { BrandLogo } from '@/components/BrandLogo';
import { ThemeToggle } from '@/components/ThemeToggle';
import { Toaster } from '@/components/Toaster';

export default function AuthLayout({
    title,
    description,
    children,
}: PropsWithChildren<{ title: string; description?: string }>) {
    return (
        <div className="relative flex min-h-screen flex-col items-center justify-center gap-8 bg-canvas px-5 py-12 text-ink">
            <ThemeToggle className="absolute right-4 top-4 bg-surface" />

            <Link href="/" aria-label="NexxBuild">
                <BrandLogo className="h-9 w-auto" />
            </Link>

            <div className="neu w-full max-w-sm rounded-[var(--radius-xl)] bg-surface p-7">
                <h1 className="font-display text-xl font-semibold">{title}</h1>
                {description && <p className="mt-1.5 text-sm text-muted">{description}</p>}
                <div className="mt-6">{children}</div>
            </div>

            <Toaster />
        </div>
    );
}
