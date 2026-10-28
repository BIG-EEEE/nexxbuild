import { ArrowUpRight } from "lucide-react";
import { Marquee } from "@/components/motion/marquee";
import { PauseControl } from "@/components/motion/pause-control";

/**
 * Signal Lime marquee. Copy is limited to claims verified in docs/HOMEPAGE-CONTENT.md (the
 * unconfirmed phrase "under one roof" is intentionally not used). The pause control satisfies
 * WCAG 2.2.2 for auto-moving content.
 */
const messages = [
  "Software, web and automation, built for what's next.",
  "Start a project and tell us what you need to build",
];

function Message({ text }: { text: string }) {
  return (
    <span className="mr-12 inline-flex items-center gap-2.5 whitespace-nowrap">
      <span className="grid size-[22px] place-items-center rounded-full bg-accent-foreground text-accent">
        <ArrowUpRight className="size-3.5" strokeWidth={2.4} aria-hidden="true" />
      </span>
      <b className="font-semibold">{text}</b>
    </span>
  );
}

export function AnnouncementBar() {
  return (
    <div
      role="region"
      aria-label="Announcement"
      className="relative flex h-11 items-center bg-accent text-sm font-medium text-accent-foreground"
    >
      <Marquee durationSeconds={40} className="flex-1" trackClassName="pl-12">
        {[...messages, ...messages].map((text, i) => (
          <Message key={i} text={text} />
        ))}
      </Marquee>
      <PauseControl className="mr-1 shrink-0 bg-accent text-accent-foreground hover:bg-accent-foreground/10" />
    </div>
  );
}
