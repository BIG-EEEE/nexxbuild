"use client";

import { Pause, Play } from "lucide-react";
import { useState } from "react";
import { cn } from "@/lib/utils/cn";

/**
 * Pause/play for all auto-moving content (WCAG 2.2.2 Pause, Stop, Hide). It sets
 * <html data-motion="paused">, which every `.nx-ambient` animation honours in CSS, and which the
 * JS-driven loops (hero tile cycling) read through `isMotionPaused()`.
 */
export function isMotionPaused() {
  return typeof document !== "undefined" && document.documentElement.dataset.motion === "paused";
}

export function PauseControl({ className }: { className?: string }) {
  const [paused, setPaused] = useState(false);

  function toggle() {
    const next = !paused;
    setPaused(next);
    if (next) document.documentElement.dataset.motion = "paused";
    else delete document.documentElement.dataset.motion;
  }

  return (
    <button
      type="button"
      onClick={toggle}
      aria-pressed={paused}
      className={cn(
        "nx-control inline-flex h-11 min-w-11 items-center justify-center gap-2 rounded-full px-3 text-label font-medium transition-colors",
        className,
      )}
    >
      {paused ? (
        <Play className="size-4" aria-hidden="true" />
      ) : (
        <Pause className="size-4" aria-hidden="true" />
      )}
      <span className="max-sm:sr-only">{paused ? "Play animations" : "Pause animations"}</span>
    </button>
  );
}
