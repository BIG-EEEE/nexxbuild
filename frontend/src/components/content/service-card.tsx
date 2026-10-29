import Link from "next/link";
import { ArrowIcon } from "@/components/ui/arrow-icon";
import { Icon3d } from "./icon-3d";
import type { ServiceSummary } from "@/lib/content/schema";
import { cn } from "@/lib/utils/cn";

/**
 * Service card. One link (the title) is stretched over the whole card, so the card is one tab stop
 * and one click target. It carries no project screenshot: the same few images would repeat across
 * several services, so the work is shown once, in its own section.
 */
export function ServiceCard({
  service,
  number,
  className,
}: {
  service: ServiceSummary;
  number: number;
  className?: string;
}) {
  return (
    <article
      className={cn(
        "group relative flex h-full flex-col overflow-hidden rounded-card border border-border bg-surface transition-colors duration-300 ease-decel hover:bg-muted motion-reduce:transition-none",
        className,
      )}
    >
      <div className="flex flex-1 flex-col gap-3 p-6 md:p-8">
        <div className="mb-2 flex items-start justify-between">
          <span
            aria-hidden="true"
            className="font-display text-h3 font-bold text-highlight tabular-nums"
          >
            {String(number).padStart(2, "0")}
          </span>
          {service.icon && (
            <span className="-mt-3 -mr-1 block transition-transform duration-500 ease-decel group-hover:-translate-y-1.5 group-hover:scale-105 group-hover:rotate-[-6deg] motion-reduce:transition-none motion-reduce:group-hover:transform-none">
              <Icon3d name={service.icon} size={112} />
            </span>
          )}
        </div>
        <h3 className="font-display text-h3">
          <Link
            href={`/services/${service.slug}`}
            className="nx-control rounded-chip after:absolute after:inset-0 after:content-['']"
          >
            {service.name}
            <ArrowIcon className="size-[0.7em]" />
          </Link>
        </h3>
        <p className="max-w-[46ch] text-muted-foreground">{service.summary}</p>
      </div>
    </article>
  );
}
