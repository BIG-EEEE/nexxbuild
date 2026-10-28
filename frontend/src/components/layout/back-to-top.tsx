"use client";

import { ArrowUp } from "lucide-react";
import { useEffect, useState } from "react";
import { cn } from "@/lib/utils/cn";

/** Appears after the first screen. Scrolls to the top and moves focus to the document start. */
export function BackToTop() {
  const [show, setShow] = useState(false);

  useEffect(() => {
    const onScroll = () => setShow(window.scrollY > window.innerHeight * 0.8);
    onScroll();
    window.addEventListener("scroll", onScroll, { passive: true });
    return () => window.removeEventListener("scroll", onScroll);
  }, []);

  return (
    <button
      type="button"
      aria-label="Back to top"
      tabIndex={show ? 0 : -1}
      aria-hidden={!show}
      onClick={() => {
        window.scrollTo({ top: 0 });
        document.getElementById("top")?.focus({ preventScroll: true });
      }}
      className={cn(
        "nx-control fixed right-4 bottom-4 z-[55] grid size-[52px] place-items-center rounded-full bg-foreground text-background transition-[opacity,transform] duration-300 ease-decel hover:-translate-y-0.5 motion-reduce:transition-none",
        show
          ? "translate-y-0 scale-100 opacity-100"
          : "pointer-events-none translate-y-3.5 scale-90 opacity-0",
      )}
    >
      <ArrowUp className="size-5" aria-hidden="true" />
    </button>
  );
}
