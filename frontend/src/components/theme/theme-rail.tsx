"use client";

import { Moon, Sun } from "lucide-react";
import { useTheme } from "@/hooks/use-theme";
import { cn } from "@/lib/utils/cn";

/**
 * Left-edge vertical theme switch (Ohio furniture, approved in M1). Shown from 1025px up (same as the approved homepage); below that
 * the header toggle is used. Two explicit buttons (dark / light) with aria-pressed.
 */
export function ThemeRail() {
  const { theme, setTheme } = useTheme();
  const item = (value: "dark" | "light", label: string, icon: React.ReactNode) => (
    <button
      type="button"
      aria-label={label}
      aria-pressed={theme === value}
      onClick={() => setTheme(value)}
      className={cn(
        "nx-control grid size-[34px] place-items-center rounded-full text-muted-foreground transition-colors",
        theme === value && "bg-foreground/15 text-foreground",
      )}
    >
      {icon}
    </button>
  );
  return (
    <div
      role="group"
      aria-label="Colour theme"
      className="fixed top-[42%] left-[18px] z-[15] hidden flex-col gap-1 rounded-full bg-surface p-1 min-[1025px]:flex"
    >
      {item("dark", "Dark theme", <Moon className="size-[17px]" aria-hidden="true" />)}
      {item("light", "Light theme", <Sun className="size-[17px]" aria-hidden="true" />)}
    </div>
  );
}
