import { usePage } from '@inertiajs/react';
import { Seo } from '@/components/marketing/Seo';
import { SocialLinks } from '@/components/marketing/SocialLinks';
import { type SiteSetting } from '@/types/models';

type ComingSoonSettings = {
    headline: string | null;
    message: string | null;
    launch_at: string | null;
    cta_label: string | null;
    cta_url: string | null;
};

/**
 * Server-enforced Coming Soon mode (M14) — rendered in place of whatever
 * public page a signed-out visitor requested, by EnsurePublicSiteIsLaunched.
 * There is no dedicated route for this page and no redirect to it, so
 * there is nothing for a redirect loop to loop through.
 */
export default function ComingSoon({
    seo,
    settings,
}: {
    seo: { title: string; description: string | null; robots: string };
    settings: ComingSoonSettings;
}) {
    const { siteSettings } = usePage<{ siteSettings: SiteSetting }>().props;

    const launchDate = settings.launch_at
        ? new Date(settings.launch_at + 'T00:00:00').toLocaleDateString(undefined, {
              year: 'numeric',
              month: 'long',
              day: 'numeric',
          })
        : null;

    return (
        <div className="flex min-h-screen flex-col bg-canvas text-ink">
            <Seo title={seo.title} description={seo.description} robots={seo.robots} path="/" />

            <main className="flex flex-1 flex-col items-center justify-center px-5 py-20 text-center sm:px-6">
                <p className="font-display text-lg font-semibold tracking-wide">{siteSettings.brand_name}</p>

                <h1 className="mt-8 max-w-xl text-balance font-display text-3xl font-semibold tracking-tight sm:text-4xl">
                    {settings.headline || `${siteSettings.brand_name} is launching soon`}
                </h1>

                {settings.message && (
                    <p className="mt-4 max-w-md text-balance text-base leading-relaxed text-muted">
                        {settings.message}
                    </p>
                )}

                {launchDate && (
                    <p className="mt-6 text-sm text-dim">
                        Expected launch: <span className="font-medium text-ink">{launchDate}</span>
                    </p>
                )}

                {settings.cta_label && settings.cta_url && (
                    <a
                        href={settings.cta_url}
                        className="mt-8 inline-flex items-center justify-center rounded-[var(--radius-lg)] bg-accent px-6 py-3 text-sm font-medium text-accent-ink transition-transform hover:-translate-y-px"
                    >
                        {settings.cta_label}
                    </a>
                )}

                <SocialLinks className="mt-10" />
            </main>

            <footer className="px-5 pb-8 text-center text-xs text-dim">
                © {new Date().getFullYear()} {siteSettings.brand_name}
            </footer>
        </div>
    );
}
