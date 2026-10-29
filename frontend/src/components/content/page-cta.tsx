import { primaryCta } from "@/config/navigation";
import { ButtonLink } from "@/components/ui/button";
import { Container } from "@/components/ui/container";
import { Heading } from "@/components/ui/heading";
import { Icon3d } from "./icon-3d";

/**
 * Closing call to action for inner pages. It links to the existing enquiry entry point (/contact),
 * the same destination as the header's primary action, so there is one place to start a project.
 */
export function PageCta({
  title = "Tell us what you need to build.",
  description = "Describe the project and we will come back to talk it through.",
  label = primaryCta.label,
  href = primaryCta.href,
}: {
  title?: string;
  description?: string;
  label?: string;
  href?: string;
}) {
  return (
    <section aria-labelledby="cta-title" className="pb-0">
      <Container>
        <div className="rounded-[16px] border border-border bg-surface px-6 py-16 text-center md:py-20">
          <Icon3d name="chat-text" size={104} float className="mx-auto mb-4" />
          <Heading id="cta-title" level={2} size="h1" className="mx-auto mb-4 max-w-[20ch]">
            {title}
          </Heading>
          <p className="mx-auto mb-8 max-w-[48ch] text-lead text-muted-foreground">{description}</p>
          <ButtonLink href={href} variant="accent" withIcon>
            {label}
          </ButtonLink>
        </div>
      </Container>
    </section>
  );
}
