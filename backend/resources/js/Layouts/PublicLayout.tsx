import { type PropsWithChildren } from 'react';
import { DemoBanner } from '@/components/DemoBanner';
import { Toaster } from '@/components/Toaster';
import { Footer } from '@/components/marketing/Footer';
import { GoogleAnalytics } from '@/components/marketing/GoogleAnalytics';
import { Navigation } from '@/components/marketing/Navigation';

export default function PublicLayout({ children }: PropsWithChildren) {
    return (
        <div className="min-h-screen bg-canvas text-ink print:bg-white print:text-black">
            <a
                href="#main"
                className="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-50 focus:rounded-md focus:bg-accent focus:px-4 focus:py-2 focus:text-accent-ink"
            >
                Skip to content
            </a>

            <GoogleAnalytics />
            <DemoBanner />
            <Navigation />

            {/* Same defensive clip PortalLayout's <main> already applies —
                a single overflowing element inside page/block content
                should never blow out the whole document's horizontal
                scroll width (M17 bug: a bare `grid` with no explicit
                grid-cols base in the Hero block did exactly that). */}
            <main id="main" className="overflow-x-hidden print:p-0">
                {children}
            </main>

            <div className="print:hidden">
                <Footer />
            </div>

            <Toaster />
        </div>
    );
}
