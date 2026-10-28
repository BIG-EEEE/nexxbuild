import Image from "next/image";
import { site } from "@/config/site";
import { cn } from "@/lib/utils/cn";

/**
 * Brand lockup. Dark and light artwork are both in the HTML and CSS shows the one for the active
 * theme, so there is no flash or hydration difference. Under `compactBelow` (px-free, via the
 * `icon` prop) callers can show only the mark. SVGs are served as-is (`unoptimized`).
 */
export function Wordmark({ className }: { className?: string }) {
  return (
    <>
      <Image
        src={site.logo.compactDark}
        alt={site.name}
        width={530}
        height={84}
        unoptimized
        priority
        className={cn("h-[30px] w-auto md:h-[34px] light:hidden", className)}
      />
      <Image
        src={site.logo.compactLight}
        alt={site.name}
        width={530}
        height={84}
        unoptimized
        priority
        className={cn("hidden h-[30px] w-auto md:h-[34px] light:block", className)}
      />
    </>
  );
}

export function Mark({ className }: { className?: string }) {
  return (
    <>
      <Image
        src={site.logo.markOnInk}
        alt={site.name}
        width={818}
        height={818}
        unoptimized
        priority
        className={cn("size-8 light:hidden", className)}
      />
      <Image
        src={site.logo.markLight}
        alt={site.name}
        width={818}
        height={818}
        unoptimized
        priority
        className={cn("hidden size-8 light:block", className)}
      />
    </>
  );
}
