import Image from "next/image";
import Link from "next/link";
import { ArrowIcon } from "@/components/ui/arrow-icon";
import type { ProjectSummary } from "@/lib/content/schema";
import { cn } from "@/lib/utils/cn";

/**
 * Project card. The title link is stretched over the card (one tab stop). A project with no cover
 * image shows its name on a plain surface: no broken-image icon and no stand-in picture.
 */
export function ProjectCard({
  project,
  serviceNames = [],
  priority = false,
  className,
}: {
  project: ProjectSummary;
  serviceNames?: string[];
  /** True only for a card that is part of the first screen. */
  priority?: boolean;
  className?: string;
}) {
  const { cover } = project;
  return (
    <article
      className={cn(
        "group relative flex h-full flex-col overflow-hidden rounded-card border border-border bg-surface transition-colors duration-300 ease-decel hover:bg-muted motion-reduce:transition-none",
        className,
      )}
    >
      <div className="aspect-[16/10] overflow-hidden border-b border-border bg-background">
        {cover ? (
          <Image
            src={cover.url}
            alt={cover.alt}
            width={cover.width}
            height={cover.height}
            sizes="(min-width: 768px) 44vw, 88vw"
            unoptimized
            loading={priority ? "eager" : "lazy"}
            className="size-full object-cover object-top transition-transform duration-500 ease-decel group-hover:scale-[1.02] motion-reduce:transition-none motion-reduce:group-hover:scale-100"
          />
        ) : (
          <div className="grid size-full place-items-center p-6">
            <span className="font-display text-h2 text-muted-foreground">{project.name}</span>
          </div>
        )}
      </div>
      <div className="flex flex-1 flex-col gap-2.5 p-6 md:p-7">
        <p className="text-label font-semibold text-muted-foreground">{project.category}</p>
        <h3 className="font-display text-h3 [overflow-wrap:anywhere]">
          <Link
            href={`/work/${project.slug}`}
            className="nx-control rounded-chip after:absolute after:inset-0 after:content-['']"
          >
            {project.name}
            <ArrowIcon className="size-[0.7em]" />
          </Link>
        </h3>
        <p className="max-w-[46ch] text-muted-foreground">{project.summary}</p>
        {serviceNames.length > 0 && (
          <p className="mt-auto pt-3 text-small text-muted-foreground">
            <span className="sr-only">Services: </span>
            {serviceNames.join(" · ")}
          </p>
        )}
      </div>
    </article>
  );
}
