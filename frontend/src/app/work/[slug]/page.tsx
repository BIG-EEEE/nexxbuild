import type { Metadata } from "next";
import Image from "next/image";
import Link from "next/link";
import { notFound } from "next/navigation";
import { PageCta } from "@/components/content/page-cta";
import { PageHero } from "@/components/content/page-hero";
import { PreviewNotice } from "@/components/content/preview-notice";
import { ProjectCard } from "@/components/content/project-card";
import { SplitSection, WideSection } from "@/components/content/split-section";
import { TechChips } from "@/components/content/tech-chips";
import { JsonLd } from "@/components/seo/json-ld";
import { ArrowIcon } from "@/components/ui/arrow-icon";
import { ButtonLink } from "@/components/ui/button";
import { Container } from "@/components/ui/container";
import { primaryCta } from "@/config/navigation";
import { content } from "@/lib/content/repository";
import { isPreviewOnly } from "@/lib/content/visibility";
import { getEnv } from "@/lib/env";
import { breadcrumbJsonLd, projectJsonLd } from "@/lib/seo/jsonld";
import { buildMetadata } from "@/lib/seo/metadata";

type Props = { params: Promise<{ slug: string }> };

export async function generateStaticParams() {
  return (await content().getProjects()).map((p) => ({ slug: p.slug }));
}

export async function generateMetadata({ params }: Props): Promise<Metadata> {
  const { slug } = await params;
  const project = await content().getProjectBySlug(slug);
  if (!project) return { robots: { index: false, follow: false } };
  const image = project.seo.image ?? project.cover;
  return await buildMetadata({
    path: `/work/${project.slug}`,
    title: project.seo.title,
    description: project.seo.description,
    image: image
      ? { path: image.url, width: image.width, height: image.height, alt: image.alt }
      : undefined,
    indexable: !isPreviewOnly(project.status),
  });
}

export default async function ProjectPage({ params }: Props) {
  const { slug } = await params;
  const project = await content().getProjectBySlug(slug);
  if (!project) notFound();

  const env = getEnv();
  const [services, related, technologies, allServices] = await Promise.all([
    content().getServicesForProject(project),
    content().getRelatedProjects(project),
    content().getTechnologies(project.technologies),
    content().getServices(),
  ]);
  const serviceNames = new Map(allServices.map((s) => [s.slug, s.name]));
  // The cover is already shown above, so it is not repeated as the first screen.
  const screens = project.screenshots.filter((s) => s.media.url !== project.cover?.url);
  const crumbs = [
    { name: "Home", href: "/" },
    { name: "Work", href: "/work" },
    { name: project.name, href: `/work/${project.slug}` },
  ];

  return (
    <>
      {isPreviewOnly(project.status) && <PreviewNotice what="project page" />}
      <JsonLd
        data={[
          projectJsonLd(env.SITE_URL, {
            slug: project.slug,
            name: project.name,
            description: project.seo.description,
            imageUrl: (project.seo.image ?? project.cover)?.url,
            keywords: technologies.map((t) => t.name),
          }),
          breadcrumbJsonLd(
            env.SITE_URL,
            crumbs.map((c) => ({ name: c.name, path: c.href })),
          ),
        ]}
      />

      <PageHero
        breadcrumbs={crumbs}
        meta={project.category}
        title={project.name}
        lead={project.summary}
        actions={
          <>
            <ButtonLink href={primaryCta.href} variant="accent" withIcon>
              Start a similar project
            </ButtonLink>
            {project.externalUrl && (
              <ButtonLink
                href={project.externalUrl}
                variant="secondary"
                showArrow
                target="_blank"
                rel="noopener noreferrer"
              >
                Visit the live site
                <span className="sr-only"> (opens in a new tab)</span>
              </ButtonLink>
            )}
          </>
        }
      />

      {project.cover && (
        <section aria-label={`${project.name} cover image`} className="pb-14 md:pb-20">
          <Container>
            <div className="overflow-hidden rounded-card border border-border bg-surface">
              <Image
                src={project.cover.url}
                alt={project.cover.alt}
                width={project.cover.width}
                height={project.cover.height}
                sizes="(min-width: 1320px) 1320px, 88vw"
                priority
                unoptimized
                className="h-auto w-full"
              />
            </div>
          </Container>
        </section>
      )}

      <SplitSection id="overview" title="The project">
        <div className="space-y-5 text-lead">
          {project.context.map((text) => (
            <p key={text}>{text}</p>
          ))}
        </div>
        <dl className="mt-10 grid gap-x-10 gap-y-8 md:grid-cols-2">
          {services.length > 0 && (
            <div className="border-t border-border pt-5">
              <dt className="mb-3 text-label font-semibold text-muted-foreground">
                Services provided
              </dt>
              <dd className="m-0">
                <ul className="m-0 flex list-none flex-col gap-2 p-0">
                  {services.map((service) => (
                    <li key={service.slug}>
                      <Link
                        href={`/services/${service.slug}`}
                        className="group nx-control inline-flex min-h-11 items-center rounded-chip underline decoration-highlight decoration-1 underline-offset-4 hover:text-muted-foreground"
                      >
                        {service.name}
                        <ArrowIcon />
                      </Link>
                    </li>
                  ))}
                </ul>
              </dd>
            </div>
          )}
          <div className="border-t border-border pt-5">
            <dt className="mb-3 text-label font-semibold text-muted-foreground">Category</dt>
            <dd className="m-0">{project.category}</dd>
          </div>
        </dl>
      </SplitSection>

      {project.work.length > 0 && (
        <SplitSection
          id="built"
          title="What was built"
          description="The parts of the delivered product."
        >
          <ul className="m-0 grid list-none gap-x-10 p-0 md:grid-cols-2">
            {project.work.map((item) => (
              <li key={item.title} className="border-t border-border py-6">
                <h3 className="mb-1.5 font-display text-[1.25rem] leading-tight font-bold tracking-[-0.015em]">
                  {item.title}
                </h3>
                <p className="text-muted-foreground">{item.description}</p>
              </li>
            ))}
          </ul>
        </SplitSection>
      )}

      {project.solution.length > 0 && (
        <SplitSection id="solution" title="How it works">
          <div className="space-y-5 text-lead">
            {project.solution.map((text) => (
              <p key={text}>{text}</p>
            ))}
          </div>
        </SplitSection>
      )}

      {screens.length > 0 && (
        <WideSection id="screens" title="Screens">
          <ul className="m-0 grid list-none gap-6 p-0 md:grid-cols-2">
            {screens.map((shot, i) => {
              const portrait = shot.media.height > shot.media.width;
              return (
                <li
                  key={shot.media.url}
                  className={portrait ? "md:max-w-[22rem]" : "md:col-span-2"}
                >
                  <figure className="m-0">
                    <div className="overflow-hidden rounded-card border border-border bg-surface">
                      <Image
                        src={shot.media.url}
                        alt={shot.media.alt}
                        width={shot.media.width}
                        height={shot.media.height}
                        sizes={
                          portrait
                            ? "(min-width: 768px) 22rem, 88vw"
                            : "(min-width: 1320px) 1320px, 88vw"
                        }
                        loading={i === 0 ? "eager" : "lazy"}
                        unoptimized
                        className="h-auto w-full"
                      />
                    </div>
                    {shot.caption && (
                      <figcaption className="mt-3 text-small text-muted-foreground">
                        {shot.caption}
                      </figcaption>
                    )}
                  </figure>
                </li>
              );
            })}
          </ul>
        </WideSection>
      )}

      {technologies.length > 0 && (
        <SplitSection id="technology" title="Technology">
          <TechChips items={technologies} label={`Technologies used for ${project.name}`} />
        </SplitSection>
      )}

      {project.outcomes.length > 0 && (
        <SplitSection id="outcomes" title="Results" description="Verified outcomes only.">
          <ul className="m-0 list-none p-0">
            {project.outcomes.map((outcome) => (
              <li key={outcome} className="border-t border-border py-5 text-lead first:border-t-0">
                {outcome}
              </li>
            ))}
          </ul>
        </SplitSection>
      )}

      {related.length > 0 && (
        <WideSection id="related" title="Related projects">
          <ul className="m-0 grid list-none gap-5 p-0 md:grid-cols-2">
            {related.map((p) => (
              <li key={p.slug}>
                <ProjectCard
                  project={p}
                  serviceNames={p.services.flatMap((s) => serviceNames.get(s) ?? [])}
                />
              </li>
            ))}
          </ul>
        </WideSection>
      )}

      <PageCta
        title="Have something similar in mind?"
        description="Describe what you need. We will tell you what we would do and what we still need to know."
      />
    </>
  );
}
