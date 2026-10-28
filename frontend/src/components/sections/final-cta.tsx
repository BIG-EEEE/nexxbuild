import { primaryCta, secondaryCta } from "@/config/navigation";
import { ButtonLink } from "@/components/ui/button";
import { Container } from "@/components/ui/container";
import { Heading } from "@/components/ui/heading";

export function FinalCta() {
  return (
    <section id="contact" aria-labelledby="cta-title" className="pb-0">
      <Container>
        <div className="rounded-[16px] border border-border bg-surface px-6 py-20 text-center md:py-24">
          <Heading id="cta-title" level={2} size="h1" className="mx-auto mb-7 max-w-[20ch]">
            Let&rsquo;s build something meaningful.
          </Heading>
          <div className="flex flex-wrap justify-center gap-3">
            <ButtonLink href={primaryCta.href} variant="accent" withIcon>
              Tell us about your project
            </ButtonLink>
            <ButtonLink href={secondaryCta.href} variant="secondary" showArrow>
              {secondaryCta.label}
            </ButtonLink>
          </div>
        </div>
      </Container>
    </section>
  );
}
