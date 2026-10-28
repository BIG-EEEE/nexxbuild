import { cva, type VariantProps } from "class-variance-authority";
import type { ComponentProps } from "react";
import { cn } from "@/lib/utils/cn";

const headingVariants = cva("font-display text-balance", {
  variants: {
    size: {
      display: "text-display",
      h1: "text-h1",
      h2: "text-h2",
      h3: "text-h3",
    },
  },
  defaultVariants: { size: "h2" },
});

type Level = 1 | 2 | 3 | 4;

/**
 * `level` sets the semantic element (document outline), `size` sets the visual step. They are
 * separate on purpose: one H1 per page, but section titles may look like display text.
 */
export function Heading({
  level = 2,
  size,
  className,
  ...props
}: { level?: Level } & VariantProps<typeof headingVariants> &
  Omit<ComponentProps<"h2">, "children"> & {
    children: React.ReactNode;
  }) {
  const Tag = `h${level}` as const;
  return <Tag className={cn(headingVariants({ size }), className)} {...props} />;
}
