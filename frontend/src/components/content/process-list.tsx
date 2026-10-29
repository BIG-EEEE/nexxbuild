import type { z } from "zod";
import type { titledTextSchema } from "@/lib/content/schema";

type Step = z.infer<typeof titledTextSchema>;

/** An ordered list: the order is real here, so it is a real <ol>. Numerals are decorative. */
export function ProcessList({ steps }: { steps: readonly Step[] }) {
  return (
    <ol className="m-0 grid list-none gap-x-10 gap-y-0 p-0 md:grid-cols-2">
      {steps.map((step, i) => (
        <li key={step.title} className="flex gap-5 border-t border-border py-6">
          <span
            aria-hidden="true"
            className="w-8 shrink-0 font-display text-h3 font-bold text-highlight tabular-nums"
          >
            {i + 1}
          </span>
          <div>
            <h3 className="mb-1.5 font-display text-[1.25rem] leading-tight font-bold tracking-[-0.015em]">
              {step.title}
            </h3>
            <p className="text-muted-foreground">{step.description}</p>
          </div>
        </li>
      ))}
    </ol>
  );
}
