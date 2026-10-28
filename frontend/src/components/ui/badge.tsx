import { cva, type VariantProps } from "class-variance-authority";
import type { ComponentProps } from "react";
import { cn } from "@/lib/utils/cn";

const badgeVariants = cva("inline-flex items-center gap-2 rounded-full text-label font-medium", {
  variants: {
    variant: {
      pill: "border border-border bg-surface py-1.5 pr-4 pl-1.5 text-muted-foreground",
      chip: "bg-foreground/10 px-3.5 py-1.5 text-foreground",
      /** Explicit non-content marker, e.g. development fixtures. Uses words, not colour alone. */
      notice:
        "border border-border bg-muted px-3 py-1 text-center text-eyebrow font-semibold tracking-[0.04em] text-muted-foreground uppercase sm:tracking-[0.08em]",
    },
  },
  defaultVariants: { variant: "chip" },
});

export function Badge({
  variant,
  className,
  ...props
}: VariantProps<typeof badgeVariants> & ComponentProps<"span">) {
  return <span className={cn(badgeVariants({ variant }), className)} {...props} />;
}
