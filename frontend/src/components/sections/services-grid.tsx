import { services } from "@/config/site";
import { Reveal } from "@/components/motion/reveal";
import { Section, SectionHeader } from "@/components/ui/section";

/**
 * Six cells in a bordered grid (no inner cards). Service names and summaries come from
 * config/site.ts; M4 swaps this source for the CMS. Numerals use the highlight colour.
 */
export function ServicesGrid() {
  return (
    <Section id="services" aria-labelledby="services-title">
      <SectionHeader
        id="services-title"
        title="One partner. Six capabilities."
        description="From a first website to the software and automation that runs the business behind it."
      />
      <Reveal>
        <ul className="m-0 grid list-none overflow-hidden rounded-[16px] border border-border p-0 md:grid-cols-2 lg:grid-cols-3">
          {services.map((service, i) => (
            <li
              key={service.slug}
              className="border-b border-border bg-background p-8 not-last:border-b md:p-9 md:nth-[2n]:border-l lg:nth-[2n]:border-l-0 lg:nth-[3n]:border-l lg:nth-[3n+2]:border-l"
            >
              <span className="mb-12 block font-display text-sm font-semibold text-highlight">
                {String(i + 1).padStart(2, "0")}
              </span>
              <h3 className="mb-2.5 font-display text-[1.45rem] leading-tight font-bold tracking-[-0.02em]">
                {service.name}
              </h3>
              <p className="text-[0.9375rem] text-muted-foreground">{service.summary}</p>
            </li>
          ))}
        </ul>
      </Reveal>
    </Section>
  );
}
