import Link from "next/link";
import { Fragment } from "react";

export type BreadcrumbItem = { name: string; href: string };

/**
 * Visible breadcrumb trail (docs/SITEMAP.md: breadcrumbs on services and work). The last item is the
 * current page and is not a link. The same list feeds the BreadcrumbList JSON-LD, so what is shown
 * and what is declared cannot differ.
 */
export function Breadcrumbs({
  items,
  className = "mb-8 md:mb-10",
}: {
  items: BreadcrumbItem[];
  className?: string;
}) {
  return (
    <nav aria-label="Breadcrumb" className={className}>
      <ol className="m-0 flex list-none flex-wrap items-center gap-x-2 gap-y-1 p-0 text-small text-muted-foreground">
        {items.map((item, i) => {
          const last = i === items.length - 1;
          return (
            <Fragment key={item.href}>
              <li className="min-w-0">
                {last ? (
                  <span aria-current="page" className="text-foreground">
                    {item.name}
                  </span>
                ) : (
                  <Link
                    href={item.href}
                    className="rounded-chip underline decoration-border underline-offset-4 transition-colors hover:text-foreground hover:decoration-foreground"
                  >
                    {item.name}
                  </Link>
                )}
              </li>
              {!last && (
                <li aria-hidden="true" className="select-none">
                  /
                </li>
              )}
            </Fragment>
          );
        })}
      </ol>
    </nav>
  );
}
