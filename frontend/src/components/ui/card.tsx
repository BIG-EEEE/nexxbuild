import type { ComponentProps } from "react";
import { cn } from "@/lib/utils/cn";

/** Surface container: hairline border, 14px radius, no shadow (depth comes from surface contrast). */
export function Card({ className, ...props }: ComponentProps<"div">) {
  return (
    <div
      className={cn("overflow-hidden rounded-card border border-border bg-surface", className)}
      {...props}
    />
  );
}
