import type { ReactNode } from "react";
import { Container } from "@/components/ui/container";
import { Heading } from "@/components/ui/heading";
import { Breadcrumbs, type BreadcrumbItem } from "./breadcrumbs";

/**
 * Inner-page opening: breadcrumb, one H1, one lead paragraph and the actions. Left-aligned and
 * wide, unlike the centred homepage section headers, because an inner page is read, not scanned.
 */
export function PageHero({
  breadcrumbs,
  title,
  lead,
  meta,
  actions,
  aside,
}: {
  breadcrumbs: BreadcrumbItem[];
  title: string;
  lead: ReactNode;
  /** Small line above the title, e.g. a project category. */
  meta?: ReactNode;
  actions?: ReactNode;
  /** Decorative visual (3D icons) shown to the right from the lg breakpoint. */
  aside?: ReactNode;
}) {
  return (
    <section
      aria-labelledby="page-title"
      className="relative overflow-hidden pt-10 pb-14 md:pt-14 md:pb-20"
    >
      <Container>
        <Breadcrumbs items={breadcrumbs} />
        {meta && <p className="mb-4 text-label font-semibold text-muted-foreground">{meta}</p>}
        <Heading id="page-title" level={1} size="display" className="max-w-[18ch]">
          {title}
        </Heading>
        <div className="mt-6 max-w-[58ch] text-lead text-muted-foreground">{lead}</div>
        {actions && <div className="mt-8 flex flex-wrap items-center gap-3">{actions}</div>}
      </Container>
      {aside && (
        <div
          aria-hidden="true"
          className="pointer-events-none absolute top-10 right-[max(2rem,6vw)] bottom-0 hidden w-[26rem] lg:block"
        >
          {aside}
        </div>
      )}
    </section>
  );
}
