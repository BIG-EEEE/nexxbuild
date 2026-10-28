import type { ComponentProps } from "react";
import { cn } from "@/lib/utils/cn";
import { Container } from "./container";
import { Heading } from "./heading";

/** Landmark section with consistent vertical rhythm. `id` doubles as the scroll-spy target. */
export function Section({ id, className, children, ...props }: ComponentProps<"section">) {
  return (
    <section id={id} className={cn("section-y", className)} {...props}>
      <Container>{children}</Container>
    </section>
  );
}

export function SectionHeader({
  title,
  description,
  id,
  className,
}: {
  title: string;
  description?: string;
  /** id of the heading, for aria-labelledby on the section. */
  id?: string;
  className?: string;
}) {
  return (
    <header className={cn("mx-auto mb-12 max-w-3xl text-center md:mb-14", className)}>
      <Heading id={id} level={2} size="h1" className="mx-auto max-w-[22ch]">
        {title}
      </Heading>
      {description && (
        <p className="mx-auto mt-5 max-w-[54ch] text-lead text-muted-foreground">{description}</p>
      )}
    </header>
  );
}
