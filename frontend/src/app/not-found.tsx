import { ButtonLink } from "@/components/ui/button";
import { Container } from "@/components/ui/container";
import { Heading } from "@/components/ui/heading";

// Next serves this with HTTP 404 and adds noindex automatically.
export default function NotFound() {
  return (
    <section className="section-y" aria-labelledby="nf-title">
      <Container className="flex flex-col items-start gap-5">
        <p className="font-display text-sm font-semibold text-highlight">404</p>
        <Heading id="nf-title" level={1} size="h1">
          This page does not exist
        </Heading>
        <p className="max-w-[48ch] text-lead text-muted-foreground">
          The link may be old or mistyped. Head back to the homepage and start from there.
        </p>
        <ButtonLink href="/" variant="primary" withIcon>
          Go to the homepage
        </ButtonLink>
      </Container>
    </section>
  );
}
