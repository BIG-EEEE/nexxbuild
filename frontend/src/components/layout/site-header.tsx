"use client";

import Link from "next/link";
import { usePathname } from "next/navigation";
import { useCallback, useRef, useState } from "react";
import { primaryCta, secondaryCta, type NavItem } from "@/config/navigation";
import { isPlannedPath } from "@/config/routes";
import { ButtonLink } from "@/components/ui/button";
import { ArrowIcon } from "@/components/ui/arrow-icon";
import { ThemeToggle } from "@/components/theme/theme-toggle";
import { MobileMenu } from "@/components/navigation/mobile-menu";
import { cn } from "@/lib/utils/cn";
import type { BrandLogo } from "@/lib/brand-types";
import { Mark, Wordmark } from "./logo";

/**
 * Sticky header: round menu button, logo, centre pill nav (current page marked), theme toggle and the
 * two actions. Under 1024px the pill nav lives in the full-screen menu; under 768px the wordmark
 * becomes the mark and the secondary action hides. The header is above the menu (z-60 vs z-40) so
 * the menu button stays operable while the menu is open.
 */
export function SiteHeader({
  items,
  menuItems = items,
  logo,
}: {
  items: NavItem[];
  menuItems?: NavItem[];
  logo?: BrandLogo;
}) {
  const [open, setOpen] = useState(false);
  const burgerRef = useRef<HTMLButtonElement>(null);
  const pathname = usePathname();
  const isCurrent = (href: string) => pathname === href || pathname.startsWith(`${href}/`);
  const close = useCallback(() => setOpen(false), []);

  return (
    <>
      <header className="sticky top-0 z-[60] bg-background/[.88] py-2.5 backdrop-blur-[16px]">
        <div className="mx-auto flex w-[min(96vw,1480px)] items-center justify-between gap-2 md:gap-3">
          <button
            ref={burgerRef}
            type="button"
            aria-label={open ? "Close menu" : "Open menu"}
            aria-expanded={open}
            aria-controls="site-menu"
            onClick={() => setOpen((v) => !v)}
            className="nx-control relative size-12 shrink-0 rounded-full border border-border bg-surface md:size-[54px]"
          >
            <span
              aria-hidden="true"
              className={cn(
                "absolute top-1/2 left-1/2 -ml-2.5 h-0.5 w-5 rounded-sm bg-foreground transition-transform duration-[350ms] ease-decel motion-reduce:transition-none",
                open ? "rotate-45" : "-translate-y-1",
              )}
            />
            <span
              aria-hidden="true"
              className={cn(
                "absolute top-1/2 left-1/2 -ml-2.5 h-0.5 w-5 rounded-sm bg-foreground transition-transform duration-[350ms] ease-decel motion-reduce:transition-none",
                open ? "-rotate-45" : "translate-y-1 scale-x-[0.65]",
              )}
            />
          </button>

          <Link
            href="/"
            aria-label="NexxBuild home"
            className="nx-blur flex h-12 items-center rounded-full px-3 md:h-[54px] md:max-[1024px]:px-5 min-[1025px]:px-1.5"
          >
            <span className="hidden md:block">
              <Wordmark logo={logo} />
            </span>
            <span className="md:hidden">
              <Mark logo={logo} />
            </span>
          </Link>

          <nav
            aria-label="Primary"
            className="nx-blur hidden gap-0.5 rounded-full border border-border bg-surface/90 p-1.5 backdrop-blur-sm min-[1025px]:flex"
          >
            {items.map((item) => (
              <Link
                key={item.href}
                href={item.href}
                prefetch={isPlannedPath(item.href) ? false : undefined}
                aria-current={isCurrent(item.href) ? "page" : undefined}
                className="group relative rounded-full py-3 pr-[22px] pl-5 text-[0.9375rem] font-medium text-muted-foreground transition-colors hover:bg-foreground/10 hover:text-foreground aria-[current]:bg-foreground/10 aria-[current]:text-foreground"
              >
                {item.label}
                <ArrowIcon className="absolute top-1/2 right-1.5 -mt-[5.5px] ml-0 size-[11px]" />
              </Link>
            ))}
          </nav>

          <div className="flex items-center gap-2 md:gap-2.5">
            <ThemeToggle className="min-[1025px]:hidden" />
            <ButtonLink
              href={secondaryCta.href}
              variant="secondary"
              showArrow
              arrowClassName="ml-0.5 size-3.5"
              className="hidden md:inline-flex"
            >
              {secondaryCta.label.replace("Explore our", "Our")}
            </ButtonLink>
            <ButtonLink
              href={primaryCta.href}
              variant="accent"
              withIcon
              aria-label={primaryCta.label}
              className="max-[379px]:pr-3"
            >
              <span className="max-[379px]:hidden">{primaryCta.label}</span>
              <span className="min-[380px]:hidden" aria-hidden="true">
                Start
              </span>
            </ButtonLink>
          </div>
        </div>
      </header>
      <MobileMenu open={open} onClose={close} items={menuItems} returnFocusTo={burgerRef} />
    </>
  );
}
