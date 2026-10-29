import { Link, usePage } from '@inertiajs/react';
import { type PropsWithChildren } from 'react';
import { Toaster } from '@/components/Toaster';

export default function AuthLayout({
    title,
    description,
    children,
}: PropsWithChildren<{ title: string; description?: string }>) {
    const { siteSettings } = usePage<{ siteSettings?: { brand_name?: string } | null }>().props;
    const brand = siteSettings?.brand_name ?? 'NexxBuild';

    return (
        <div className="flex min-h-screen flex-col items-center justify-center gap-8 bg-canvas px-5 py-12 text-ink">
            <Link href="/" className="font-display text-lg font-semibold tracking-wide">
                {brand.toUpperCase()}
            </Link>

            <div className="neu w-full max-w-sm rounded-[var(--radius-xl)] bg-surface p-7">
                <h1 className="text-xl font-semibold">{title}</h1>
                {description && <p className="mt-1.5 text-sm text-muted">{description}</p>}
                <div className="mt-6">{children}</div>
            </div>

            <Toaster />
        </div>
    );
}
