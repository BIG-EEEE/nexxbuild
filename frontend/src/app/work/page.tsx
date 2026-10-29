import type { Metadata } from "next";
import { PageCta } from "@/components/content/page-cta";
import { Icon3d } from "@/components/content/icon-3d";
import { PageHero } from "@/components/content/page-hero";
import { PreviewNotice } from "@/components/content/preview-notice";
import { ProjectCard } from "@/components/content/project-card";
import { WideSection } from "@/components/content/split-section";
import { JsonLd } from "@/components/seo/json-ld";
import { ButtonLink } from "@/components/ui/button";
import { EmptyState } from "@/components/ui/states";
import { primaryCta } from "@/config/navigation";
import { content } from "@/lib/content/repository";
import { isPreviewOnly } from "@/lib/content/visibility";
import { getEnv } from "@/lib/env";
import { breadcrumbJsonLd } from "@/lib/seo/jsonld";
import { buildMetadata } from "@/lib/seo/metadata";

/**
 * With no visible project the page is a short holding page and is not indexable, so search never
 * sees an empty portfolio. The route and its metadata follow the content, not a fixed setting.
 */
export async function generateMetadata(): Promise<Metadata> {
  const hasProjects = (await content().getProjects()).length > 0;
  return buildMetadata({
    path: "/work",
    title: "Work",
    description:
      "Real products built by NexxBuild: a website with quote engine, a mobile app, a workflow automation platform and an e-commerce storefront.",
    indexable: hasProjects,
  });
}

/**
 * Four approved projects do not justify a filter, so the page is a plain grid with a clear list of
 * services on each card. Add category filtering when the portfolio has enough projects to need it.
 */
export default async function WorkPage() {
  const env = getEnv();
  const [projects, services] = await Promise.all([
    content().getProjects(),
    content().getServices(),
  ]);
  const serviceNames = new Map(services.map((s) => [s.slug, s.name]));
  // Only services that at least one visible project evidences, so no link leads to an empty list.
  const linkedServices = services.filter((s) => projects.some((p) => p.services.includes(s.slug)));

  return (
    <>
      {projects.some((p) => isPreviewOnly(p.status)) && (
        <PreviewNotice message="The projects on this page are waiting for the owner’s approval (client permission and attribution). They are not public and are hidden from visitors, search engines and the sitemap." />
      )}
      <JsonLd
        data={breadcrumbJsonLd(env.SITE_URL, [
          { name: "Home", path: "/" },
          { name: "Work", path: "/work" },
        ])}
      />
      <PageHero
        breadcrumbs={[
          { name: "Home", href: "/" },
          { name: "Work", href: "/work" },
        ]}
        aside={
          <>
            <Icon3d
              name="folder-fav"
              size={200}
              float
              tilt={-5}
              className="absolute top-4 left-6"
            />
            <Icon3d
              name="chart"
              size={150}
              float
              tilt={7}
              delay={1.4}
              className="absolute top-2 right-10"
            />
            <Icon3d
              name="chat-text"
              size={120}
              float
              tilt={-8}
              delay={2.6}
              className="absolute top-52 right-24"
            />
          </>
        }
        title="Products we built, end to end."
        lead="A website with a quote engine, a mobile app, a workflow automation platform and an online store. Each page shows what was built, how, and which of our services it evidences."
        actions={
          <ButtonLink href={primaryCta.href} variant="accent" withIcon>
            {primaryCta.label}
          </ButtonLink>
        }
      />

      <section aria-label="Projects" className="section-y pt-0">
        <div className="container-nx">
          {projects.length === 0 ? (
            <EmptyState
              title="Our portfolio is being prepared"
              description="We publish a project only with the client’s recorded permission. Tell us what you need to build in the meantime."
              action={
                <ButtonLink href={primaryCta.href} variant="accent">
                  {primaryCta.label}
                </ButtonLink>
              }
            />
          ) : (
            <ul className="m-0 grid list-none gap-5 p-0 md:grid-cols-2">
              {projects.map((project, i) => (
                <li key={project.slug}>
                  <ProjectCard
                    project={project}
                    priority={i < 2}
                    serviceNames={project.services.flatMap((s) => serviceNames.get(s) ?? [])}
                  />
                </li>
              ))}
            </ul>
          )}
        </div>
      </section>

      {linkedServices.length > 0 && (
        <WideSection
          id="services"
          title="The services behind the work"
          description="Each service page lists the projects that show it."
        >
          <ul className="m-0 flex list-none flex-wrap gap-3 p-0">
            {linkedServices.map((s) => (
              <li key={s.slug}>
                <ButtonLink href={`/services/${s.slug}`} variant="secondary" showArrow>
                  {s.name}
                </ButtonLink>
              </li>
            ))}
          </ul>
        </WideSection>
      )}

      <PageCta />
    </>
  );
}
