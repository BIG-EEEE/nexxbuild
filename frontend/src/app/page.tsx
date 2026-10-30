import type { Metadata } from "next";
import { CapabilityStrip } from "@/components/sections/capability-strip";
import { FinalCta } from "@/components/sections/final-cta";
import { Hero } from "@/components/sections/hero";
import { ServicesGrid } from "@/components/sections/services-grid";
import { WorkPreview } from "@/components/sections/work-preview";
import { JsonLd } from "@/components/seo/json-ld";
import { getEnv } from "@/lib/env";
import { organizationJsonLd, websiteJsonLd } from "@/lib/seo/jsonld";
import { buildMetadata } from "@/lib/seo/metadata";

export async function generateMetadata(): Promise<Metadata> {
  return buildMetadata({ path: "/" });
}

/**
 * Representative homepage SHELL for M2: it proves the foundation (tokens, themes, components,
 * motion, SEO, fixtures gating). The full homepage (globe, product strip, process stepper,
 * reviews, opener) is M3 and is specified in docs/M3-IMPLEMENTATION-HANDOFF.md.
 */
export default function HomePage() {
  const env = getEnv();
  const showFixtures = env.SHOW_DEV_FIXTURES && env.APP_ENV !== "production";

  return (
    <>
      <JsonLd data={[organizationJsonLd(env.SITE_URL), websiteJsonLd(env.SITE_URL)]} />
      <Hero />
      <CapabilityStrip />
      <ServicesGrid />
      <WorkPreview showFixtures={showFixtures} />
      <FinalCta />
    </>
  );
}
