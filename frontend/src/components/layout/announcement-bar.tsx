import { ArrowUpRight } from "lucide-react";
import { Marquee } from "@/components/motion/marquee";
import { PauseControl } from "@/components/motion/pause-control";

/**
 * Signal Lime marquee, with the same two messages as the approved homepage so the bar reads the same
 * on every page. (The phrase "under one roof" is marked unconfirmed in docs/HOMEPAGE-CONTENT.md; it is
 * shown because the owner approved the mockup.) The pause control satisfies WCAG 2.2.2 for
 * auto-moving content.
 */
const messages = [
  { text: "Start a project and tell us what you need to build", icon: true },
  { text: "Websites, custom software and AI automation under one roof", icon: false },
];

function Message({ text, icon }: { text: string; icon: boolean }) {
  return (
    <span className="mr-12 inline-flex items-center gap-2.5 whitespace-nowrap">
      {icon && (
        <span className="grid size-[22px] place-items-center rounded-full bg-accent-foreground text-accent">
          <ArrowUpRight className="size-3.5" strokeWidth={2.4} aria-hidden="true" />
        </span>
      )}
      {icon ? <b className="font-semibold">{text}</b> : text}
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
        {[...messages, ...messages].map((m, i) => (
          <Message key={i} text={m.text} icon={m.icon} />
        ))}
      </Marquee>
      <PauseControl className="mr-1 shrink-0 bg-accent text-accent-foreground hover:bg-accent-foreground/10" />
    </div>
  );
}
