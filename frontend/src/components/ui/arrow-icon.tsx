import { ArrowUpRight } from "lucide-react";
import { cn } from "@/lib/utils/cn";

/**
 * Inline diagonal arrow for link items (owner rule). Hidden at rest, revealed on hover, keyboard
 * focus and tap/press. The parent link or button must carry the `group` class.
 */
export function ArrowIcon({ className }: { className?: string }) {
  return (
    <ArrowUpRight
      aria-hidden="true"
      strokeWidth={2.2}
      className={cn(
        "ml-1 inline-block size-[1em] shrink-0 -translate-x-1.5 translate-y-1.5 opacity-0 transition-[opacity,transform] duration-[450ms] ease-decel",
        "group-hover:translate-x-0 group-hover:translate-y-0 group-hover:opacity-100",
        "group-focus-visible:translate-x-0 group-focus-visible:translate-y-0 group-focus-visible:opacity-100",
        "group-active:translate-x-0 group-active:translate-y-0 group-active:opacity-100",
        "motion-reduce:transition-none",
        className,
      )}
    />
  );
}
