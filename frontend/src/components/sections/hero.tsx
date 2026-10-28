import { primaryCta, secondaryCta } from "@/config/navigation";
import { site } from "@/config/site";
import { Badge } from "@/components/ui/badge";
import { ButtonLink } from "@/components/ui/button";
import { Container } from "@/components/ui/container";
import { Heading } from "@/components/ui/heading";
import { TechStack } from "./tech-stack";

/** Centred hero: pill, two-line display headline, one sentence, two actions (Direction A). */
export function Hero() {
  return (
    <section aria-labelledby="hero-title" className="pt-14 pb-10 text-center md:pt-20">
      <Container>
        <TechStack />
        <Badge variant="pill" className="mt-6">
          <b className="rounded-full bg-accent px-2.5 py-0.5 text-eyebrow font-semibold text-accent-foreground">
            {site.name}
          </b>
          {site.descriptor}
        </Badge>
        <Heading id="hero-title" level={1} size="display" className="mx-auto mt-6 max-w-[17ch]">
          We build what&rsquo;s next for your{" "}
          <em className="text-highlight not-italic">business.</em>
        </Heading>
        <p className="mx-auto mt-6 max-w-[52ch] text-lead text-muted-foreground">
          Websites, custom software and intelligent automation designed to move your business
          forward.
        </p>
        <div className="mt-8 flex flex-wrap justify-center gap-3">
          <ButtonLink href={primaryCta.href} variant="primary" withIcon>
            {primaryCta.label}
          </ButtonLink>
          <ButtonLink href={secondaryCta.href} variant="secondary" showArrow>
            {secondaryCta.label}
          </ButtonLink>
        </div>
      </Container>
    </section>
  );
}
