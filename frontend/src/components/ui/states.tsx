import { AlertTriangle } from "lucide-react";
import type { ReactNode } from "react";
import { cn } from "@/lib/utils/cn";

/** Skeleton shaped like the content it stands in for. Decorative: hidden from assistive tech. */
export function Skeleton({ className }: { className?: string }) {
  return (
    <div
      aria-hidden="true"
      className={cn("animate-pulse rounded-card bg-muted motion-reduce:animate-none", className)}
    />
  );
}

/** Inline loading indicator with a text alternative. */
export function Spinner({ label = "Loading" }: { label?: string }) {
  return (
    <span role="status" className="inline-flex items-center gap-2 text-small text-muted-foreground">
      <span
        aria-hidden="true"
        className="size-4 animate-spin rounded-full border-2 border-border border-t-foreground motion-reduce:animate-none"
      />
      {label}
    </span>
  );
}

/** Short sentence plus the next action (docs/DESIGN-SYSTEM.md, Empty). */
export function EmptyState({
  title,
  description,
  action,
  className,
}: {
  title: string;
  description?: string;
  action?: ReactNode;
  className?: string;
}) {
  return (
    <div
      className={cn(
        "flex flex-col items-center gap-3 rounded-card border border-dashed border-border px-6 py-14 text-center",
        className,
      )}
    >
      <p className="font-display text-h3">{title}</p>
      {description && <p className="max-w-[48ch] text-muted-foreground">{description}</p>}
      {action && <div className="mt-2">{action}</div>}
    </div>
  );
}

/** Failure state. The status is stated in words and an icon, never by colour alone. */
export function ErrorState({
  title = "Something went wrong",
  description,
  action,
  className,
}: {
  title?: string;
  description?: string;
  action?: ReactNode;
  className?: string;
}) {
  return (
    <div
      role="alert"
      className={cn(
        "flex flex-col items-start gap-3 rounded-card border border-border bg-surface p-6",
        className,
      )}
    >
      <p className="flex items-center gap-2 font-display text-h3">
        <AlertTriangle className="size-6 text-[#f59e0b]" aria-hidden="true" />
        {title}
      </p>
      {description && <p className="max-w-[56ch] text-muted-foreground">{description}</p>}
      {action}
    </div>
  );
}
