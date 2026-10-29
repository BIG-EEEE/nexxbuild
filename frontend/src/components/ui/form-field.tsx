"use client";

import { AlertCircle, ChevronDown } from "lucide-react";
import { useId, type ComponentProps, type ReactNode } from "react";
import { cn } from "@/lib/utils/cn";

const controlClass =
  "nx-control block w-full rounded-[10px] border border-border bg-background px-4 text-body text-foreground placeholder:text-muted-foreground transition-colors hover:border-muted-foreground focus-visible:border-ring aria-invalid:border-[#f59e0b] disabled:cursor-not-allowed disabled:opacity-50";

export function Input({ className, ...props }: ComponentProps<"input">) {
  return <input className={cn(controlClass, "h-[52px]", className)} {...props} />;
}

/** Native select with a drawn chevron: keyboard and screen-reader behaviour stay the browser's own. */
export function Select({ className, children, ...props }: ComponentProps<"select">) {
  return (
    <div className="relative">
      <select className={cn(controlClass, "h-[52px] appearance-none pr-11", className)} {...props}>
        {children}
      </select>
      <ChevronDown
        className="pointer-events-none absolute top-1/2 right-4 size-4 -translate-y-1/2 text-muted-foreground"
        aria-hidden="true"
      />
    </div>
  );
}

export function Textarea({ className, ...props }: ComponentProps<"textarea">) {
  return <textarea className={cn(controlClass, "min-h-32 py-3.5", className)} {...props} />;
}

type FieldProps = {
  label: string;
  helper?: string;
  /** Error text. Rendered with an icon and role=alert so it never relies on colour alone. */
  error?: string;
  required?: boolean;
  className?: string;
  /** Render prop receives the ids/aria attributes to spread onto the control. */
  children: (control: {
    id: string;
    "aria-describedby"?: string;
    "aria-invalid"?: boolean;
    required?: boolean;
  }) => ReactNode;
};

/** Visible label above, helper below, error below with icon (docs/DESIGN-SYSTEM.md, form controls). */
export function FormField({ label, helper, error, required, className, children }: FieldProps) {
  const uid = useId();
  const id = `field-${uid}`;
  const helperId = helper ? `${id}-helper` : undefined;
  const errorId = error ? `${id}-error` : undefined;
  const describedBy = [helperId, errorId].filter(Boolean).join(" ") || undefined;

  return (
    <div className={cn("flex flex-col gap-2", className)}>
      <label htmlFor={id} className="text-small font-medium text-foreground">
        {label}
        {required && (
          <span className="ml-1 text-muted-foreground" aria-hidden="true">
            (required)
          </span>
        )}
      </label>
      {children({
        id,
        "aria-describedby": describedBy,
        "aria-invalid": error ? true : undefined,
        required,
      })}
      {helper && (
        <p id={helperId} className="text-label text-muted-foreground">
          {helper}
        </p>
      )}
      {error && (
        <p
          id={errorId}
          role="alert"
          className="flex items-start gap-1.5 text-label font-medium text-foreground"
        >
          <AlertCircle className="mt-px size-4 shrink-0 text-[#f59e0b]" aria-hidden="true" />
          <span>Error: {error}</span>
        </p>
      )}
    </div>
  );
}
