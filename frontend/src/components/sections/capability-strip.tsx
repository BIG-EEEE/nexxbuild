import { Icon, type IconName } from "@/components/icons/icon";
import { Container } from "@/components/ui/container";

/** Five outlined capabilities with hairline separators (Ohio feature-strip pattern). */
const items = [
  { icon: "website", label: "Websites and e-commerce" },
  { icon: "software", label: "Custom software and web apps" },
  { icon: "mobile", label: "Mobile applications" },
  { icon: "automation", label: "AI and business automation" },
  { icon: "api", label: "API and systems integration" },
] as const satisfies readonly { icon: IconName; label: string }[];

export function CapabilityStrip() {
  return (
    <Container>
      <ul
        aria-label="Capabilities"
        className="m-0 grid list-none grid-cols-1 gap-y-4 p-0 min-[520px]:grid-cols-2 lg:grid-cols-5 lg:gap-y-0"
      >
        {items.map(({ icon, label }) => (
          <li
            key={label}
            className="flex min-h-11 items-center gap-3.5 px-1 py-1.5 text-[0.9375rem] leading-tight font-medium lg:border-l lg:border-border lg:px-[22px] lg:first:border-l-0"
          >
            <span className="grid size-[46px] shrink-0 place-items-center rounded-full border border-border text-highlight">
              <Icon name={icon} size={22} strokeWidth={1.6} />
            </span>
            {label}
          </li>
        ))}
      </ul>
    </Container>
  );
}
