import type { Metadata, Viewport } from "next";
import localFont from "next/font/local";
import { AnnouncementBar } from "@/components/layout/announcement-bar";
import { BackToTop } from "@/components/layout/back-to-top";
import { getBrand } from "@/lib/brand";
import { SiteFooter } from "@/components/layout/site-footer";
import { SiteHeader } from "@/components/layout/site-header";
import { ThemeRail } from "@/components/theme/theme-rail";
import { menuNav, navItems } from "@/config/navigation";
import { site } from "@/config/site";
import { content } from "@/lib/content/repository";
import { getEnv } from "@/lib/env";
import { themeInitScript } from "@/lib/theme";
import "./globals.css";

/**
 * Bricolage Grotesque (SIL OFL 1.1, owner decision in M1). The variable file and its OFL.txt are
 * committed in src/fonts. The Fontshare faces (Clash Grotesk, Pilcrow Rounded) and SlimKing are
 * NOT used and must never be committed. `adjustFontFallback` keeps the swap from shifting layout.
 */
const bricolage = localFont({
  src: "../fonts/BricolageGrotesque-Variable.ttf",
  variable: "--font-bricolage",
  weight: "200 800",
  display: "swap",
  adjustFontFallback: "Arial",
  preload: true,
});

export async function generateMetadata(): Promise<Metadata> {
  const env = getEnv();
  const brand = await getBrand();
  return {
    metadataBase: new URL(env.SITE_URL),
    applicationName: site.name,
    title: { default: `${site.name}: ${site.tagline}`, template: `%s | ${site.name}` },
    description: site.description,
    formatDetection: { telephone: false, email: false, address: false },
    // From the CMS site settings (admin: Settings); the .ico and Apple icon stay as built-in fallbacks.
    icons: { icon: brand.favicon },
  };
}

export const viewport: Viewport = {
  width: "device-width",
  initialScale: 1,
  colorScheme: "dark light",
  themeColor: "#111a18",
};

export default async function RootLayout({ children }: { children: React.ReactNode }) {
  const hasWork = (await content().getProjects()).length > 0;
  const { logo } = await getBrand();
  const items = navItems({ hasWork });
  return (
    // Dark is rendered by the server for every visitor (owner decision D-24). The init script
    // switches to light only for a stored explicit choice, hence suppressHydrationWarning.
    <html
      lang={site.locale}
      data-theme="dark"
      className={bricolage.variable}
      suppressHydrationWarning
    >
      <head>
        <script dangerouslySetInnerHTML={{ __html: themeInitScript }} />
      </head>
      <body className="min-h-dvh" suppressHydrationWarning>
        <a
          href="#main"
          className="sr-only focus:not-sr-only focus:fixed focus:top-3 focus:left-3 focus:z-[100] focus:rounded-button focus:bg-accent focus:px-5 focus:py-3 focus:font-semibold focus:text-accent-foreground"
        >
          Skip to main content
        </a>
        <AnnouncementBar />
        <SiteHeader items={items} menuItems={menuNav} logo={logo} />
        <ThemeRail />
        <main id="main" tabIndex={-1} className="outline-none">
          {children}
        </main>
        <SiteFooter hasWork={hasWork} logo={logo} />
        <BackToTop />
      </body>
    </html>
  );
}
