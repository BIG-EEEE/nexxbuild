import type { ReactNode } from "react";
import { cn } from "@/lib/utils/cn";

/**
 * Seamless horizontal loop. The content is rendered twice and the copy is aria-hidden, so
 * assistive tech and crawlers see it once. Pauses on hover, via the global pause control
 * (html[data-motion=paused]) and under reduced motion, where it becomes a scrollable row.
 * Duration is a CSS variable so slow ambient loops (30-70s) stay a design decision.
 */
export function Marquee({
  children,
  durationSeconds = 40,
  className,
  trackClassName,
}: {
  children: ReactNode;
  durationSeconds?: number;
  className?: string;
  trackClassName?: string;
}) {
  return (
    <div className={cn("group/marquee overflow-hidden motion-reduce:overflow-x-auto", className)}>
      <div
        className={cn(
          "nx-ambient flex w-max animate-marquee will-change-transform group-hover/marquee:[animation-play-state:paused]",
          trackClassName,
        )}
        style={{ "--marquee-duration": `${durationSeconds}s` } as React.CSSProperties}
      >
        <div className="flex shrink-0 items-center">{children}</div>
        <div className="flex shrink-0 items-center" aria-hidden="true">
          {children}
        </div>
      </div>
    </div>
  );
}
