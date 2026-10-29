import { Plus } from "lucide-react";
import type { z } from "zod";
import type { faqSchema } from "@/lib/content/schema";

type Faq = z.infer<typeof faqSchema>;

/**
 * Native disclosure widgets: keyboard and screen-reader operable with no JavaScript. The icon
 * turns with the open state via the `group-open` variant (CSS only).
 */
export function FaqList({ items }: { items: Faq[] }) {
  if (items.length === 0) return null;
  return (
    <div className="divide-y divide-border border-y border-border">
      {items.map((item) => (
        <details key={item.question} className="group py-1">
          <summary className="nx-control flex min-h-14 cursor-pointer list-none items-center justify-between gap-6 rounded-card py-3 font-display text-[1.125rem] font-semibold [&::-webkit-details-marker]:hidden">
            {item.question}
            <Plus
              aria-hidden="true"
              className="size-5 shrink-0 text-muted-foreground transition-transform duration-300 ease-decel group-open:rotate-45 motion-reduce:transition-none"
            />
          </summary>
          <p className="max-w-[62ch] pb-5 text-muted-foreground">{item.answer}</p>
        </details>
      ))}
    </div>
  );
}
