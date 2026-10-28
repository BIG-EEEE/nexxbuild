import Link from "next/link";
import type { ComponentProps } from "react";
import { cn } from "@/lib/utils/cn";
import { ArrowIcon } from "./arrow-icon";

/** Inline link with the standard hover arrow. Body links get an underline in the highlight colour. */
export function TextLink({
  className,
  children,
  arrow = true,
  ...props
}: ComponentProps<typeof Link> & { arrow?: boolean }) {
  return (
    <Link
      className={cn(
        "group inline-flex items-center rounded-chip underline decoration-highlight decoration-1 underline-offset-4 transition-colors hover:text-foreground",
        className,
      )}
      {...props}
    >
      {children}
      {arrow && <ArrowIcon />}
    </Link>
  );
}
