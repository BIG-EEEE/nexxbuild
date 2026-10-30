"use client";

import { Moon, Sun } from "lucide-react";
import { useTheme } from "@/hooks/use-theme";
import { cn } from "@/lib/utils/cn";

/**
 * Switches between dark (default) and light. Both icons are always in the DOM and CSS picks one
 * from [data-theme], so the server markup is identical to the client's and nothing flickers.
 */
export function ThemeToggle({ className }: { className?: string }) {
  const { theme, toggleTheme } = useTheme();
  const isLight = theme === "light";

  return (
    <button
      type="button"
      onClick={toggleTheme}
      aria-label={isLight ? "Switch to dark theme" : "Switch to light theme"}
      aria-pressed={isLight}
      className={cn(
        "nx-control grid size-12 shrink-0 place-items-center rounded-full border border-border bg-surface text-foreground transition-colors hover:bg-muted active:scale-95 md:size-[54px]",
        className,
      )}
    >
      {/* Shows the theme it switches to, as the homepage header does. */}
      <Sun className="size-5 light:hidden" aria-hidden="true" />
      <Moon className="hidden size-5 light:block" aria-hidden="true" />
    </button>
  );
}
