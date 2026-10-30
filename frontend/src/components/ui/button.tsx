import Link from "next/link";
import { ArrowUpRight } from "lucide-react";
import { cva, type VariantProps } from "class-variance-authority";
import type { ComponentProps } from "react";
import { cn } from "@/lib/utils/cn";
import { ArrowIcon } from "./arrow-icon";

export const buttonVariants = cva(
  [
    "group nx-control inline-flex shrink-0 items-center justify-center gap-2.5 whitespace-nowrap rounded-button font-semibold",
    "text-[0.9375rem] leading-none transition-[transform,background-color,color,opacity] duration-[250ms] ease-decel",
    "hover:-translate-y-0.5 active:translate-y-px active:scale-[0.98]",
    "disabled:pointer-events-none disabled:cursor-not-allowed disabled:opacity-50 aria-disabled:pointer-events-none aria-disabled:opacity-50",
    "motion-reduce:transition-none motion-reduce:hover:translate-y-0 motion-reduce:active:scale-100",
  ],
  {
    variants: {
      variant: {
        primary: "bg-foreground text-background",
        accent: "bg-accent text-accent-foreground",
        secondary: "border border-border bg-surface text-foreground hover:bg-muted",
        ghost: "text-foreground hover:bg-muted",
      },
      size: {
        md: "h-12 px-5 md:h-[54px] md:px-6",
        sm: "h-11 px-4 text-sm",
      },
      /** Round leading icon, as in the approved header and hero buttons. */
      withIcon: { true: "pl-2 md:pl-2", false: "" },
    },
    defaultVariants: { variant: "primary", size: "md", withIcon: false },
  },
);

type Common = VariantProps<typeof buttonVariants> & { children: React.ReactNode };

function LeadingIcon({ variant }: { variant: Common["variant"] }) {
  const tone =
    variant === "accent" ? "bg-accent-foreground text-accent" : "bg-background text-foreground";
  return (
    <span className={cn("grid size-[34px] place-items-center rounded-full md:size-[38px]", tone)}>
      <ArrowUpRight
        className="size-4 transition-transform duration-300 ease-decel group-hover:translate-x-0.5 group-hover:-translate-y-0.5"
        aria-hidden="true"
      />
    </span>
  );
}

export function Button({
  variant,
  size,
  withIcon,
  className,
  children,
  type = "button",
  ...props
}: Common & Omit<ComponentProps<"button">, "children">) {
  return (
    <button
      type={type}
      className={cn(buttonVariants({ variant, size, withIcon }), className)}
      {...props}
    >
      {withIcon && <LeadingIcon variant={variant} />}
      {children}
    </button>
  );
}

export function ButtonLink({
  variant,
  size,
  withIcon,
  className,
  children,
  showArrow = false,
  arrowClassName = "-ml-1.5",
  ...props
}: Common & { showArrow?: boolean; arrowClassName?: string } & Omit<
    ComponentProps<typeof Link>,
    "children"
  >) {
  return (
    <Link className={cn(buttonVariants({ variant, size, withIcon }), className)} {...props}>
      {withIcon && <LeadingIcon variant={variant} />}
      <span>{children}</span>
      {showArrow && <ArrowIcon className={arrowClassName} />}
    </Link>
  );
}
