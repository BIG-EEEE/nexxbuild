import type { ComponentProps } from "react";
import { cn } from "@/lib/utils/cn";

/** Page-width wrapper: min(88vw, 1320px), matching the approved Ohio-derived shell. */
export function Container({ className, ...props }: ComponentProps<"div">) {
  return <div className={cn("container-nx", className)} {...props} />;
}
