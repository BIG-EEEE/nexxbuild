import type { Metadata } from "next";
import { FolderOpen, Layers, Workflow } from "lucide-react";
import Image from "next/image";
import Link from "next/link";
import { ContactHero } from "@/components/contact/contact-hero";
import { ContactFormPreview } from "@/components/sections/contact-form-preview";
import { JsonLd } from "@/components/seo/json-ld";
import { ArrowIcon } from "@/components/ui/arrow-icon";
import { ButtonLink } from "@/components/ui/button";
import { Container } from "@/components/ui/container";
import { Heading } from "@/components/ui/heading";
import { content } from "@/lib/content/repository";
import { getEnv } from "@/lib/env";
import { breadcrumbJsonLd } from "@/lib/seo/jsonld";
import { buildMetadata } from "@/lib/seo/metadata";

// noindex until M6 ships the real enquiry flow; also excluded from the sitemap (config/routes.ts).
export const metadata: Metadata = buildMetadata({
  title: "Start a project",
  description: "Tell NexxBuild what you need to build.",
  path: "/contact",
  indexable: false,
});

const include = [
  "What you want to build, and for whom",
  "Any date or budget you already have in mind",
  "A link to your current site or to examples you like",
];

/**
 * Contact page. The layout takes its cues from two references the owner supplied (a banner with a
 * vertical word and a corner breadcrumb; a form card beside an introduction; a row of three
 * contact-style items; a closing image panel), using only content that exists. There is no email,
 * phone, address, hours, map or social profile because none has been supplied (decision D-11), so
 * none is shown or invented; the three items link to pages instead.
 */
export default async function ContactPage() {
  const env = getEnv();
  const [services, projects] = await Promise.all([
    content().getServices(),
    content().getProjects(),
  ]);
  const covers = projects
    .flatMap((p) => (p.cover ? [{ name: p.name, cover: p.cover }] : []))
    .slice(0, 2);

  const links = [
    {
      icon: Layers,
      title: "Our services",
      text: "Websites, stores, software, apps, automation and integration.",
      href: "/services",
    },
    {
      icon: Workflow,
      title: "How we work",
      text: "Seven steps from discovery to hand-off.",
      href: "/#process",
    },
    ...(projects.length > 0
      ? [
          {
            icon: FolderOpen,
            title: "Our work",
            text: `${projects.length} products we built end to end.`,
            href: "/work",
          },
        ]
      : []),
  ];

  return (
    <>
      <JsonLd
        data={breadcrumbJsonLd(env.SITE_URL, [
          { name: "Home", path: "/" },
          { name: "Start a project", path: "/contact" },
        ])}
      />
      <ContactHero />

      <section aria-labelledby="enquiry-title" className="pb-16 md:pb-24">
        <Container>
          <div className="grid items-start gap-10 lg:grid-cols-[minmax(0,5fr)_minmax(0,7fr)] lg:gap-16">
            <div className="lg:pt-6">
              <p className="mb-4 text-label font-semibold text-muted-foreground">Get in touch</p>
              <Heading id="enquiry-title" level={2} size="h1" className="max-w-[16ch]">
                Tell us what you need, in your own words.
              </Heading>
              <p className="mt-6 max-w-[46ch] text-lead text-muted-foreground">
                A few lines about the business and the problem is enough to start. If you already
                know the date, the budget or what you like, add it.
              </p>
              <div className="mt-10 border-t border-border pt-6">
                <h3 className="mb-4 font-display text-[1.125rem] font-bold">What to include</h3>
                <ul className="m-0 flex list-none flex-col gap-3 p-0 text-muted-foreground">
                  {include.map((item) => (
                    <li key={item} className="flex gap-3">
                      <span
                        aria-hidden="true"
                        className="mt-[0.7em] size-1.5 shrink-0 rounded-full bg-accent"
                      />
                      {item}
                    </li>
                  ))}
                </ul>
              </div>
            </div>

            <div className="rounded-[22px] border border-border bg-surface p-6 md:p-10">
              <h3 className="mb-7 font-display text-h3">Tell us about your project</h3>
              <ContactFormPreview
                projectTypes={services.map((s) => ({ value: s.slug, label: s.name }))}
              />
            </div>
          </div>
        </Container>
      </section>

      <section aria-label="Before you write" className="pb-16 md:pb-24">
        <Container>
          <ul className="m-0 grid list-none gap-10 border-y border-border p-0 py-12 md:grid-cols-3 md:gap-6">
            {links.map(({ icon: Icon, title, text, href }) => (
              <li key={title} className="flex flex-col items-center text-center">
                <span className="mb-5 grid size-14 place-items-center rounded-full bg-surface text-foreground">
                  <Icon className="size-6" aria-hidden="true" />
                </span>
                <Link
                  href={href}
                  className="group nx-control rounded-chip font-display text-[1.25rem] font-bold tracking-[-0.015em]"
                >
                  {title}
                  <ArrowIcon className="size-[0.8em]" />
                </Link>
                <p className="mt-2 max-w-[28ch] text-muted-foreground">{text}</p>
              </li>
            ))}
          </ul>
        </Container>
      </section>

      {covers.length > 0 && (
        <section aria-labelledby="see-work-title" className="pb-0">
          <Container>
            <div className="grid items-center gap-10 overflow-hidden rounded-[22px] border border-border bg-surface p-7 md:p-12 lg:grid-cols-2">
              <div>
                <p className="mb-4 w-fit rounded-full bg-foreground/10 px-4 py-1.5 text-label font-semibold">
                  Not ready to write?
                </p>
                <Heading id="see-work-title" level={2} size="h2" className="max-w-[18ch]">
                  Look at what we have built first.
                </Heading>
                <p className="mt-4 mb-8 max-w-[42ch] text-muted-foreground">
                  Real products, each with what was built and how.
                </p>
                <ButtonLink href="/work" variant="primary" withIcon>
                  See our work
                </ButtonLink>
              </div>
              <ul className="m-0 grid list-none grid-cols-2 gap-4 p-0">
                {covers.map(({ name, cover }) => (
                  <li
                    key={name}
                    className="overflow-hidden rounded-card border border-border bg-background"
                  >
                    <Image
                      src={cover.url}
                      alt={cover.alt}
                      width={cover.width}
                      height={cover.height}
                      sizes="(min-width: 1024px) 22vw, 44vw"
                      unoptimized
                      loading="lazy"
                      className="aspect-[4/5] w-full object-cover object-top"
                    />
                  </li>
                ))}
              </ul>
            </div>
          </Container>
        </section>
      )}
    </>
  );
}
