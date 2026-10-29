import type { ReactNode } from "react";
import { Container } from "@/components/ui/container";
import { Heading } from "@/components/ui/heading";
import { cn } from "@/lib/utils/cn";

/**
 * Editorial section: the title on the left, the content on the right from the lg breakpoint, stacked
 * below it. Gives inner pages a different rhythm from the centred homepage sections while using the
 * same tokens. The section is labelled by its own heading (a landmark for screen-reader users).
 */
export function SplitSection({
  id,
  title,
  description,
  children,
  className,
}: {
  id: string;
  title: string;
  description?: string;
  children: ReactNode;
  className?: string;
}) {
  return (
    <section aria-labelledby={`${id}-title`} id={id} className={cn("section-y pt-0", className)}>
      <Container>
        <div className="grid gap-8 border-t border-border pt-10 lg:grid-cols-[minmax(0,5fr)_minmax(0,8fr)] lg:gap-16 lg:pt-14">
          <div>
            <Heading id={`${id}-title`} level={2} size="h2" className="max-w-[16ch]">
              {title}
            </Heading>
            {description && (
              <p className="mt-4 max-w-[40ch] text-muted-foreground">{description}</p>
            )}
          </div>
          <div className="min-w-0">{children}</div>
        </div>
      </Container>
    </section>
  );
}

/** Full-width section with a left-aligned title, for card grids that need the whole width. */
export function WideSection({
  id,
  title,
  description,
  children,
  className,
}: {
  id: string;
  title: string;
  description?: string;
  children: ReactNode;
  className?: string;
}) {
  return (
    <section aria-labelledby={`${id}-title`} id={id} className={cn("section-y pt-0", className)}>
      <Container>
        <div className="mb-8 max-w-3xl md:mb-10">
          <Heading id={`${id}-title`} level={2} size="h2">
            {title}
          </Heading>
          {description && <p className="mt-4 max-w-[54ch] text-muted-foreground">{description}</p>}
        </div>
        {children}
      </Container>
    </section>
  );
}
