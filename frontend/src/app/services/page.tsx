import type { Metadata } from "next";
import { PageCta } from "@/components/content/page-cta";
import { PreviewNotice } from "@/components/content/preview-notice";
import { Icon3d } from "@/components/content/icon-3d";
import { PageHero } from "@/components/content/page-hero";
import { ProjectCard } from "@/components/content/project-card";
import { ServiceCard } from "@/components/content/service-card";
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

export const metadata: Metadata = buildMetadata({
  path: "/services",
  title: "Services",
  description:
    "Websites, e-commerce, custom software, mobile apps, automation and integration: what NexxBuild builds, and the projects behind each service.",
});

export default async function ServicesPage() {
  const env = getEnv();
  const services = await content().getServices();
  const primary = services.filter((s) => s.tier === "primary");
  const supporting = services.filter((s) => s.tier === "supporting");

  const projects = await content().getProjects();
  const allServices = new Map(services.map((s) => [s.slug, s.name]));

  return (
    <>
      {projects.some((p) => isPreviewOnly(p.status)) && (
        <PreviewNotice message="The work listed on this page includes projects that are waiting for the owner’s approval. They are not public and are hidden from visitors, search engines and the sitemap." />
      )}
      <JsonLd
        data={breadcrumbJsonLd(env.SITE_URL, [
          { name: "Home", path: "/" },
          { name: "Services", path: "/services" },
        ])}
      />
      <PageHero
        breadcrumbs={[
          { name: "Home", href: "/" },
          { name: "Services", href: "/services" },
        ]}
        aside={
          <>
            <Icon3d name="computer" size={190} float tilt={-4} className="absolute top-2 left-4" />
            <Icon3d
              name="bag"
              size={140}
              float
              tilt={8}
              delay={1.2}
              className="absolute top-0 right-6"
            />
            <Icon3d
              name="cube"
              size={130}
              float
              tilt={-10}
              delay={2.4}
              className="absolute top-52 left-0"
            />
            <Icon3d
              name="mobile"
              size={150}
              float
              tilt={6}
              delay={0.6}
              className="absolute top-44 right-14"
            />
          </>
        }
        title="What we build for businesses."
        lead="From a first website to the software and automation that runs the business behind it. Pick the service closest to what you need, or tell us the problem and we will help you choose."
        actions={
          <ButtonLink href={primaryCta.href} variant="accent" withIcon>
            {primaryCta.label}
          </ButtonLink>
        }
      />

      {services.length === 0 ? (
        <section aria-label="Services" className="section-y pt-0">
          <div className="container-nx">
            <EmptyState
              title="Our services are being prepared"
              description="Tell us what you need to build and we will take it from there."
              action={
                <ButtonLink href={primaryCta.href} variant="accent">
                  {primaryCta.label}
                </ButtonLink>
              }
            />
          </div>
        </section>
      ) : (
        <>
          {primary.length > 0 && (
            <WideSection
              id="build"
              title="Things we build"
              description="Products with their own screens, users and data."
            >
              <ul className="m-0 grid list-none gap-5 p-0 md:grid-cols-2">
                {primary.map((service, i) => (
                  <li key={service.slug}>
                    <ServiceCard service={service} number={i + 1} />
                  </li>
                ))}
              </ul>
            </WideSection>
          )}

          {supporting.length > 0 && (
            <WideSection
              id="capabilities"
              title="Capabilities that go with a build"
              description="Often part of a larger project, and available on their own."
            >
              <ul className="m-0 grid list-none gap-5 p-0 md:grid-cols-2">
                {supporting.map((service, i) => (
                  <li key={service.slug}>
                    <ServiceCard service={service} number={primary.length + i + 1} />
                  </li>
                ))}
              </ul>
            </WideSection>
          )}
        </>
      )}

      {projects.length > 0 && (
        <WideSection
          id="work"
          title="Work behind these services"
          description="Real products, each linked to the services it shows."
        >
          <ul className="m-0 grid list-none gap-5 p-0 md:grid-cols-2">
            {projects.map((project) => (
              <li key={project.slug}>
                <ProjectCard
                  project={project}
                  serviceNames={project.services.flatMap((s) => allServices.get(s) ?? [])}
                />
              </li>
            ))}
          </ul>
        </WideSection>
      )}

      <div className="pt-4">
        <PageCta
          title="Not sure which service fits?"
          description="Describe what you are trying to do. We will tell you which service fits and what we would need to know to start."
        />
      </div>
    </>
  );
}
