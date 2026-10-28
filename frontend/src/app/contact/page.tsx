import type { Metadata } from "next";
import { ContactFormPreview } from "@/components/sections/contact-form-preview";
import { JsonLd } from "@/components/seo/json-ld";
import { Container } from "@/components/ui/container";
import { Heading } from "@/components/ui/heading";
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

export default function ContactPage() {
  const env = getEnv();
  return (
    <>
      <JsonLd
        data={breadcrumbJsonLd(env.SITE_URL, [
          { name: "Home", path: "/" },
          { name: "Start a project", path: "/contact" },
        ])}
      />
      <section className="section-y" aria-labelledby="contact-title">
        <Container className="max-w-2xl">
          <Heading id="contact-title" level={1} size="h1">
            Start a project
          </Heading>
          <p className="mt-4 mb-10 text-lead text-muted-foreground">
            Tell us what you need to build and we will get back to you.
          </p>
          <ContactFormPreview />
        </Container>
      </section>
    </>
  );
}
