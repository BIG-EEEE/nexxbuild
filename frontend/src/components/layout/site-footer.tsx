import Link from "next/link";
import { primaryCta } from "@/config/navigation";
import { site } from "@/config/site";
import { content } from "@/lib/content/repository";
import { ArrowIcon } from "@/components/ui/arrow-icon";
import { Container } from "@/components/ui/container";
import type { BrandLogo } from "@/lib/brand-types";
import { Wordmark } from "./logo";
import { WorkWith } from "./work-with";

/**
 * Footer, matching the approved homepage footer (same columns, order, watermark and copyright line).
 * Only links that resolve are rendered: the homepage footer also lists About, Insights, Privacy,
 * Terms and a placeholder email that have no page or value yet, so they are left out here until
 * their milestone ships and the owner supplies the values (D-11).
 */
export async function SiteFooter({ hasWork, logo }: { hasWork: boolean; logo?: BrandLogo }) {
  // Only link a service that is public, so the footer can never point at a hidden page.
  const visible = new Set((await content().getServices()).map((s) => s.slug));
  const columns = [
    {
      heading: "Services",
      links: [
        { label: "Websites", href: "/services/website-design-development" },
        { label: "E-commerce", href: "/services/ecommerce-development" },
        { label: "Custom software", href: "/services/custom-software-web-applications" },
        { label: "AI automation", href: "/services/ai-business-automation" },
      ].filter((link) => visible.has(link.href.split("/").pop() ?? "")),
    },
    {
      heading: "Company",
      links: [
        ...(hasWork ? [{ label: "Work", href: "/work" }] : []),
        { label: "Process", href: "/#process" },
      ],
    },
    {
      heading: "Contact",
      links: [
        { label: primaryCta.label, href: primaryCta.href },
        ...site.contact.emails.map((email) => ({ label: email, href: `mailto:${email}` })),
        ...site.contact.phones.map((p) => ({ label: p.display, href: `tel:${p.tel}` })),
      ],
    },
  ];

  return (
    <footer className="mt-20 border-t border-border pt-16 pb-24 md:mt-32 md:pb-10">
      <Container>
        <div className="grid gap-10 max-md:grid-cols-2 md:grid-cols-[1.6fr_repeat(3,1fr)]">
          <div className="max-md:col-span-full">
            <Wordmark logo={logo} />
            <p className="mt-4 max-w-[30ch] text-muted-foreground">
              {site.tagline} Software, web and automation.
            </p>
          </div>
          {columns
            .filter((col) => col.links.length > 0)
            .map((col) => (
              <div key={col.heading}>
                <p className="mb-3.5 font-display text-sm text-foreground">{col.heading}</p>
                <ul className="m-0 flex list-none flex-col p-0">
                  {col.links.map((link) => (
                    <li key={link.label}>
                      <Link
                        href={link.href}
                        className="group flex min-h-11 items-center rounded-chip text-muted-foreground transition-colors hover:text-foreground md:min-h-8"
                      >
                        {link.label}
                        <ArrowIcon className="ml-1.5" />
                      </Link>
                    </li>
                  ))}
                </ul>
              </div>
            ))}
        </div>

        {/* Decorative watermark (WCAG 1.4.3 exempts pure decoration), hence the data-decorative marker
            that the axe test excludes. It carries no information; the real tagline is above. */}
        {/* The watermark is sized from its container (cqw) so it spans the full width, as on the homepage. */}
        <div className="[container-type:inline-size] mt-16">
          <p
            aria-hidden="true"
            data-decorative
            className="overflow-hidden pb-[0.06em] font-display text-[16.2cqw] leading-[0.95] font-extrabold tracking-[-0.025em] whitespace-nowrap text-foreground/[0.09] select-none [font-variant-ligatures:none]"
          >
            Built <em className="text-highlight/30 not-italic">Different.</em>
          </p>
        </div>

        <div className="mt-14 flex flex-wrap items-center justify-between gap-x-6 gap-y-4 text-label text-muted-foreground">
          <span>&copy; NexxBuild. All rights reserved.</span>
          <WorkWith />
        </div>
      </Container>
    </footer>
  );
}
