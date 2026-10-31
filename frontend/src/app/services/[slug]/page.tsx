import type { Metadata } from "next";
import { notFound } from "next/navigation";
import { FaqList } from "@/components/content/faq-list";
import { PageCta } from "@/components/content/page-cta";
import { Icon3d } from "@/components/content/icon-3d";
import { PageHero } from "@/components/content/page-hero";
import { PreviewNotice } from "@/components/content/preview-notice";
import { ProcessList } from "@/components/content/process-list";
import { Icon } from "@/components/icons/icon";
import { iconForTitle } from "@/components/icons/icon-for";
import { ProjectCard } from "@/components/content/project-card";
import { SplitSection, WideSection } from "@/components/content/split-section";
import { TechChips } from "@/components/content/tech-chips";
import { JsonLd } from "@/components/seo/json-ld";
import { ArrowIcon } from "@/components/ui/arrow-icon";
import { ButtonLink } from "@/components/ui/button";
import { primaryCta } from "@/config/navigation";
import { content } from "@/lib/content/repository";
import { isPreviewOnly } from "@/lib/content/visibility";
import { getEnv } from "@/lib/env";
import { breadcrumbJsonLd, serviceJsonLd } from "@/lib/seo/jsonld";
import { buildMetadata } from "@/lib/seo/metadata";
import Link from "next/link";

type Props = { params: Promise<{ slug: string }> };

export async function generateStaticParams() {
  return (await content().getServices()).map((s) => ({ slug: s.slug }));
}

export async function generateMetadata({ params }: Props): Promise<Metadata> {
  const { slug } = await params;
  const service = await content().getServiceBySlug(slug);
  if (!service) return { robots: { index: false, follow: false } };
  return await buildMetadata({
    path: `/services/${service.slug}`,
    title: service.seo.title,
    description: service.seo.description,
    image: service.seo.image
      ? {
          path: service.seo.image.url,
          width: service.seo.image.width,
          height: service.seo.image.height,
          alt: service.seo.image.alt,
        }
      : undefined,
    indexable: !isPreviewOnly(service.status),
  });
}

export default async function ServicePage({ params }: Props) {
  const { slug } = await params;
  const service = await content().getServiceBySlug(slug);
  if (!service) notFound();

  const env = getEnv();
  const [projects, related, technologies] = await Promise.all([
    content().getProjectsForService(service.slug),
    content().getRelatedServices(service),
    content().getTechnologies(service.technologies),
  ]);
  const serviceNames = new Map((await content().getServices()).map((s) => [s.slug, s.name]));
  const steps = service.process ?? content().engagementSteps();
  const [firstParagraph, ...moreParagraphs] = service.intro;
  const crumbs = [
    { name: "Home", href: "/" },
    { name: "Services", href: "/services" },
    { name: service.name, href: `/services/${service.slug}` },
  ];
  const cta = service.cta ?? primaryCta;

  return (
    <>
      {isPreviewOnly(service.status) && <PreviewNotice what="service page" />}
      {projects.some((p) => isPreviewOnly(p.status)) && !isPreviewOnly(service.status) && (
        <PreviewNotice message="The related work on this page includes projects that are waiting for the owner’s approval. They are not public and are hidden from visitors, search engines and the sitemap." />
      )}
      <JsonLd
        data={[
          serviceJsonLd(env.SITE_URL, {
            slug: service.slug,
            name: service.name,
            description: service.seo.description,
          }),
          breadcrumbJsonLd(
            env.SITE_URL,
            crumbs.map((c) => ({ name: c.name, path: c.href })),
          ),
        ]}
      />

      <PageHero
        breadcrumbs={crumbs}
        meta={service.tier === "primary" ? service.name : `${service.name} · capability`}
        aside={
          service.icon && (
            <Icon3d
              name={service.icon}
              size={260}
              float
              tilt={-6}
              className="absolute top-6 right-8"
            />
          )
        }
        title={service.headline}
        lead={
          <>
            <p>{firstParagraph}</p>
            {moreParagraphs.map((text) => (
              <p key={text} className="mt-4">
                {text}
              </p>
            ))}
          </>
        }
        actions={
          <>
            <ButtonLink href={cta.href} variant="accent" withIcon>
              {cta.label}
            </ButtonLink>
            {projects.length > 0 && (
              <ButtonLink href="#related-work" variant="secondary" showArrow>
                See related work
              </ButtonLink>
            )}
          </>
        }
      />

      {service.problems.length > 0 && (
        <SplitSection
          id="problems"
          title="Problems this solves"
          description="The situations that usually bring people to this service."
        >
          <ul className="m-0 list-none p-0">
            {service.problems.map((problem) => (
              <li
                key={problem}
                className="border-t border-border py-5 text-lead first:border-t-0 first:pt-0"
              >
                {problem}
              </li>
            ))}
          </ul>
        </SplitSection>
      )}

      <SplitSection
        id="included"
        title="What is included"
        description="The scope is agreed with you in planning. Not every project needs every item."
      >
        <ul className="m-0 grid list-none gap-x-10 p-0 md:grid-cols-2">
          {service.deliverables.map((item) => (
            <li key={item.title} className="border-t border-border py-6">
              <span
                aria-hidden="true"
                className="mb-4 grid size-11 place-items-center rounded-[12px] border border-border bg-surface text-highlight"
              >
                <Icon name={iconForTitle(item.title)} size={22} />
              </span>
              <h3 className="mb-1.5 font-display text-[1.25rem] leading-tight font-bold tracking-[-0.015em]">
                {item.title}
              </h3>
              <p className="text-muted-foreground">{item.description}</p>
            </li>
          ))}
        </ul>
      </SplitSection>

      {technologies.length > 0 && (
        <SplitSection
          id="technology"
          title="Technology"
          description="Chosen to fit the problem, not the other way round."
        >
          <TechChips items={technologies} label={`Technologies used for ${service.name}`} />
        </SplitSection>
      )}

      <WideSection
        id="process"
        title="How we work"
        description="A typical engagement. Not every project needs every step."
      >
        <ProcessList steps={steps} />
      </WideSection>

      {projects.length > 0 && (
        <WideSection
          id="related-work"
          title="Related work"
          description={`Projects that show ${service.name.toLowerCase()} in practice.`}
          className="scroll-mt-24"
        >
          <ul className="m-0 grid list-none gap-5 p-0 md:grid-cols-2">
            {projects.map((project) => (
              <li key={project.slug}>
                <ProjectCard
                  project={project}
                  serviceNames={project.services.flatMap((s) => serviceNames.get(s) ?? [])}
                />
              </li>
            ))}
          </ul>
        </WideSection>
      )}

      {service.faqs.length > 0 && (
        <SplitSection id="faq" title="Questions" description="Straight answers to the usual ones.">
          <FaqList items={service.faqs} />
        </SplitSection>
      )}

      {related.length > 0 && (
        <WideSection id="related-services" title="Related services">
          <ul className="m-0 grid list-none gap-5 p-0 md:grid-cols-2">
            {related.map((r) => (
              <li key={r.slug}>
                <Link
                  href={`/services/${r.slug}`}
                  className="group nx-control block h-full rounded-card border border-border bg-surface p-6 transition-colors duration-300 ease-decel hover:bg-muted motion-reduce:transition-none"
                >
                  <span className="flex items-start justify-between gap-4">
                    <span className="min-w-0">
                      <span className="font-display text-[1.25rem] font-bold tracking-[-0.015em]">
                        {r.name}
                        <ArrowIcon className="size-[0.8em]" />
                      </span>
                      <span className="mt-2 block text-muted-foreground">{r.summary}</span>
                    </span>
                    {r.icon && (
                      <Icon3d
                        name={r.icon}
                        size={72}
                        className="shrink-0 transition-transform duration-500 ease-decel group-hover:-translate-y-1 group-hover:rotate-[-6deg] motion-reduce:transition-none"
                      />
                    )}
                  </span>
                </Link>
              </li>
            ))}
          </ul>
        </WideSection>
      )}

      <PageCta
        title="Tell us what you need built."
        description="Describe what you need. We will tell you what we would do and what we still need to know."
        label={cta.label}
        href={cta.href}
      />
    </>
  );
}
