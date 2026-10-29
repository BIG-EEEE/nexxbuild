import { createElement } from "react";
import data from "./icons.json";
import { cn } from "@/lib/utils/cn";

/**
 * NexxBuild icon set: one custom set on a 24px grid, round caps and joins, drawn with `currentColor`
 * so it follows the text colour in both themes. The artwork lives once, in `icons.json`; the same file
 * produces the downloadable SVGs and the sprite in `public/icons/` (`npm run icons`).
 * Decorative by default (aria-hidden); pass `label` when the icon is the only thing naming a control.
 */
export type IconName = keyof typeof data;

type Shape = readonly [tag: string, attrs: Record<string, string | number>];
const shapes = data as unknown as Record<IconName, readonly Shape[]>;

export const iconNames = Object.keys(data) as IconName[];

export function Icon({
  name,
  size = 24,
  strokeWidth = 1.75,
  label,
  className,
}: {
  name: IconName;
  /** Rendered width and height in px. */
  size?: number;
  strokeWidth?: number;
  label?: string;
  className?: string;
}) {
  return (
    <svg
      viewBox="0 0 24 24"
      width={size}
      height={size}
      fill="none"
      stroke="currentColor"
      strokeWidth={strokeWidth}
      strokeLinecap="round"
      strokeLinejoin="round"
      role={label ? "img" : undefined}
      aria-label={label}
      aria-hidden={label ? undefined : true}
      focusable="false"
      className={cn("shrink-0", className)}
    >
      {shapes[name].map(([tag, attrs], i) => createElement(tag, { key: i, ...attrs }))}
    </svg>
  );
}
