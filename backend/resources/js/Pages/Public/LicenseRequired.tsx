import { usePage } from '@inertiajs/react';
import { Seo } from '@/components/marketing/Seo';
import { type SiteSetting } from '@/types/models';

/**
 * Rendered in place of whatever page was requested when this installation
 * has no active license, by EnsureLicenseIsActive — same "render in place,
 * never redirect" shape as ComingSoon, and deliberately generic: a public
 * visitor sees only "temporarily unavailable", never any license/error
 * detail. A Super Admin never lands here at all — the middleware sends
 * them straight to the License page instead.
 */
export default function LicenseRequired() {
    const { siteSettings } = usePage<{ siteSettings: SiteSetting }>().props;

    return (
        <div className="flex min-h-screen flex-col items-center justify-center bg-canvas px-5 py-20 text-center text-ink sm:px-6">
            <Seo
                title={`${siteSettings.brand_name} — Temporarily unavailable`}
                description={null}
                robots="noindex,nofollow"
                path="/"
            />

            <p className="font-display text-lg font-semibold tracking-wide">{siteSettings.brand_name}</p>

            <h1 className="mt-8 max-w-xl text-balance font-display text-3xl font-semibold tracking-tight sm:text-4xl">
                Temporarily unavailable
            </h1>

            <p className="mt-4 max-w-md text-balance text-base leading-relaxed text-muted">
                This site is undergoing maintenance. Please check back shortly.
            </p>
        </div>
    );
}
