"use client";

import { useEffect, useRef } from "react";
import Link from "next/link";
import { ArrowUpRight } from "lucide-react";
import { primaryCta, type NavItem } from "@/config/navigation";
import { isPlannedPath } from "@/config/routes";
import { site } from "@/config/site";
import { ButtonLink } from "@/components/ui/button";
import { cn } from "@/lib/utils/cn";

const FOCUSABLE = 'a[href], button:not([disabled]), [tabindex]:not([tabindex="-1"])';

/**
 * Full-screen menu (a modal dialog). Behaviour: focus moves in on open and returns to the opener on
 * close; Tab/Shift+Tab are trapped; Escape closes; the page behind cannot scroll; while closed the
 * whole dialog is `inert`, so its links are not in the tab order. Transitions are CSS, so they
 * collapse to instant under prefers-reduced-motion.
 */
export function MobileMenu({
  open,
  onClose,
  items,
  returnFocusTo,
}: {
  open: boolean;
  onClose: () => void;
  items: NavItem[];
  returnFocusTo: React.RefObject<HTMLElement | null>;
}) {
  const ref = useRef<HTMLDivElement>(null);

  useEffect(() => {
    if (!open) return;
    const root = ref.current;
    const opener = returnFocusTo.current;
    const previousOverflow = document.body.style.overflow;
    document.body.style.overflow = "hidden";
    root?.querySelector<HTMLElement>(FOCUSABLE)?.focus();

    function onKeyDown(event: KeyboardEvent) {
      if (event.key === "Escape") {
        event.preventDefault();
        onClose();
        return;
      }
      if (event.key !== "Tab" || !root) return;
      // The opener button lives in the header (outside the dialog) and must stay reachable to close.
      const inside = [...root.querySelectorAll<HTMLElement>(FOCUSABLE)];
      const cycle = opener ? [opener, ...inside] : inside;
      const first = cycle[0];
      const last = cycle[cycle.length - 1];
      if (!first || !last) return;
      const active = document.activeElement;
      if (event.shiftKey && active === first) {
        event.preventDefault();
        last.focus();
      } else if (!event.shiftKey && active === last) {
        event.preventDefault();
        first.focus();
      }
    }

    document.addEventListener("keydown", onKeyDown);
    return () => {
      document.removeEventListener("keydown", onKeyDown);
      document.body.style.overflow = previousOverflow;
      opener?.focus();
    };
  }, [open, onClose, returnFocusTo]);

  return (
    <div
      ref={ref}
      id="site-menu"
      role="dialog"
      aria-modal="true"
      aria-label="Site menu"
      inert={!open}
      // `visibility` must flip immediately on open (an element that is still visibility:hidden for
      // its first frame cannot take focus) and only after the fade on close.
      style={{
        transition: open ? "opacity .35s ease" : "opacity .35s ease, visibility 0s linear .35s",
      }}
      className={cn(
        "nx-blur fixed inset-0 z-40 overflow-y-auto bg-background/98 backdrop-blur-xl",
        open ? "visible opacity-100" : "invisible opacity-0",
      )}
    >
      <div className="container-nx flex min-h-full flex-col justify-between gap-10 pt-32 pb-10">
        <nav aria-label="Menu" className="flex flex-col">
          {items.map((item, i) => (
            <Link
              key={item.href}
              href={item.href}
              prefetch={isPlannedPath(item.href) ? false : undefined}
              onClick={onClose}
              style={{ transitionDelay: open ? `${0.05 + i * 0.05}s` : "0s" }}
              className={cn(
                "group flex items-baseline gap-4 py-1.5 font-display text-[clamp(2.4rem,1.4rem+5vw,5rem)] leading-[1.1] font-bold tracking-[-0.03em] transition-[opacity,transform,color] duration-[600ms] ease-decel hover:text-highlight motion-reduce:transition-none",
                open ? "translate-y-0 opacity-100" : "translate-y-7 opacity-0",
              )}
            >
              <span className="min-w-6 font-sans text-sm font-semibold tracking-[0.04em] text-highlight">
                {String(i + 1).padStart(2, "0")}
              </span>
              {item.label}
              <ArrowUpRight
                aria-hidden="true"
                className="ml-auto size-[0.5em] self-center text-highlight opacity-0 transition-opacity group-hover:opacity-100 group-focus-visible:opacity-100 group-active:opacity-100"
              />
            </Link>
          ))}
        </nav>
        <div className="flex flex-wrap items-center justify-between gap-5">
          <ButtonLink href={primaryCta.href} variant="accent" withIcon onClick={onClose}>
            {primaryCta.label}
          </ButtonLink>
          <p className="text-muted-foreground">
            {site.tagline} {site.descriptor.replaceAll(" / ", ", ")}.
          </p>
        </div>
      </div>
    </div>
  );
}
