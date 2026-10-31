import type { Metadata } from "next";
import { AboutHero } from "@/components/about/about-hero";
import { founders } from "@/config/people";
import { FinalCta } from "@/components/sections/final-cta";
import { JsonLd } from "@/components/seo/json-ld";
import { getEnv } from "@/lib/env";
import { breadcrumbJsonLd } from "@/lib/seo/jsonld";
import { buildMetadata } from "@/lib/seo/metadata";

export async function generateMetadata(): Promise<Metadata> {
  return buildMetadata({
    title: "About us",
    description: "We are NexxBuild: a software, web and automation agency, built for what's next.",
    path: "/about",
    indexable: true,
  });
}

/**
 * About page. The opening follows the owner's sketch (pill, "We are NexxBuild", the people in front
 * of the lettering); the rest of the page continues below it. Names and roles are the two the owner
 * supplied (config/people.ts); no numbers or history are shown until the owner supplies them.
 */
export default function AboutPage() {
  const env = getEnv();
  return (
    <>
      <JsonLd
        data={breadcrumbJsonLd(env.SITE_URL, [
          { name: "Home", path: "/" },
          { name: "About us", path: "/about" },
        ])}
      />
      <JsonLd
        data={{
          "@context": "https://schema.org",
          "@type": "Organization",
          name: "NexxBuild",
          url: env.SITE_URL,
          founder: founders.map((p) => ({ "@type": "Person", name: p.name, jobTitle: p.role })),
        }}
      />
      <AboutHero />
      <div className="pt-16 md:pt-24">
        <FinalCta />
      </div>
    </>
  );
}
