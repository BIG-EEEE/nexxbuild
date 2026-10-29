import Link from "next/link";
import { primaryCta } from "@/config/navigation";
import { site } from "@/config/site";
import { content } from "@/lib/content/repository";
import { ArrowIcon } from "@/components/ui/arrow-icon";
import { Container } from "@/components/ui/container";
import { Wordmark } from "./logo";

/**
 * Footer shell. Everything is configuration-driven. Only links that resolve today are rendered:
 * planned pages (About, Process, Privacy, Terms) and contact details are NOT invented here; they
 * appear when their milestone ships and the owner supplies the values (D-11).
 */
export async function SiteFooter({ hasWork }: { hasWork: boolean }) {
  const services = await content().getServices();
  const columns = [
    {
      heading: "Services",
      links: [
        { label: "All services", href: "/services" },
        ...services.map((s) => ({ label: s.name, href: `/services/${s.slug}` })),
      ],
    },
    {
      heading: "Company",
      links: hasWork ? [{ label: "Work", href: "/work" }] : [],
    },
    {
      heading: "Contact",
      links: [
        { label: primaryCta.label, href: primaryCta.href },
        ...(site.contact.email
          ? [{ label: site.contact.email, href: `mailto:${site.contact.email}` }]
          : []),
      ],
    },
  ];

  return (
    <footer className="mt-20 border-t border-border pt-16 pb-10 md:mt-32">
      <Container>
        <div className="grid gap-10 max-md:grid-cols-2 md:grid-cols-[1.6fr_repeat(3,1fr)]">
          <div className="max-md:col-span-full">
            <Wordmark />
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
        <p
          aria-hidden="true"
          data-decorative
          className="mt-16 overflow-hidden pb-[0.06em] font-display text-[clamp(2.6rem,10.4vw,12rem)] leading-[0.95] font-extrabold tracking-[-0.025em] whitespace-nowrap text-foreground/[0.09] select-none [font-variant-ligatures:none]"
        >
          Built <em className="text-highlight/30 not-italic">Different.</em>
        </p>

        <div className="mt-14 flex flex-wrap justify-between gap-3 text-label text-muted-foreground">
          <span>&copy; {new Date().getFullYear()} NexxBuild. All rights reserved.</span>
          <span>{site.descriptor}</span>
        </div>
      </Container>
    </footer>
  );
}
