import Image from "next/image";
import type { ResolvedTechnology } from "@/lib/content/repository";
import { cn } from "@/lib/utils/cn";

/**
 * Technology list. Official coloured logos sit on a white tile so dark marks stay legible in both
 * themes; there is no ring or outline around a logo (owner rule). Technologies without a logo are
 * plain text chips. Rendered as a list so assistive technology announces the count.
 */
export function TechChips({
  items,
  className,
  label,
}: {
  items: ResolvedTechnology[];
  className?: string;
  label: string;
}) {
  if (items.length === 0) return null;
  return (
    <ul aria-label={label} className={cn("m-0 flex list-none flex-wrap gap-2.5 p-0", className)}>
      {items.map((tech) => (
        <li
          key={tech.id}
          className={cn(
            "inline-flex items-center gap-2.5 rounded-full bg-foreground/10 py-1.5 text-label font-medium text-foreground",
            tech.logo ? "pr-4 pl-1.5" : "px-4",
          )}
        >
          {tech.logo && (
            <span className="grid size-7 place-items-center rounded-full bg-white">
              <Image src={tech.logo} alt="" width={16} height={16} unoptimized className="size-4" />
            </span>
          )}
          {tech.label ?? tech.name}
        </li>
      ))}
    </ul>
  );
}
