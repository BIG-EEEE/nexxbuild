import { Icon3d } from "@/components/content/icon-3d";
import { site } from "@/config/site";

const linkClass =
  "nx-control rounded-chip text-body text-muted-foreground underline decoration-border underline-offset-4 transition-colors hover:text-foreground hover:decoration-foreground";

/**
 * The vital contact details, each on its own card with a 3D icon. The values come from
 * config/site.ts (supplied by the owner). The status dot beside "Available" pings; it carries
 * `.nx-ambient`, so the pause control and prefers-reduced-motion stop it, and the status is also
 * stated in words, never by colour or motion alone. No opening hours have been supplied, so none are
 * shown.
 */
export function ContactCards() {
  const card =
    "group flex flex-col items-start gap-3 rounded-card border border-border bg-surface p-7 transition-colors duration-300 ease-decel hover:bg-muted motion-reduce:transition-none";
  const lift =
    "-ml-1 mb-2 transition-transform duration-500 ease-decel group-hover:-translate-y-1.5 group-hover:rotate-[-6deg] group-hover:scale-105 motion-reduce:transition-none motion-reduce:group-hover:transform-none";

  return (
    <ul className="m-0 grid list-none gap-5 p-0 md:grid-cols-3">
      <li className={card}>
        <Icon3d name="mail" size={96} className={lift} />
        <h3 className="font-display text-h3">Email</h3>
        <ul className="m-0 flex list-none flex-col gap-1.5 p-0">
          {site.contact.emails.map((email) => (
            <li key={email}>
              <a href={`mailto:${email}`} className={linkClass}>
                {email}
              </a>
            </li>
          ))}
        </ul>
      </li>

      <li className={card}>
        <Icon3d name="call" size={96} className={lift} />
        <h3 className="font-display text-h3">Contact</h3>
        <ul className="m-0 flex list-none flex-col gap-1.5 p-0">
          {site.contact.phones.map((phone) => (
            <li key={phone.tel}>
              <a href={`tel:${phone.tel}`} className={linkClass}>
                {phone.display}
              </a>
            </li>
          ))}
        </ul>
      </li>

      <li className={card}>
        <Icon3d name="clock" size={96} className={lift} />
        <h3 className="font-display text-h3">Working hours</h3>
        <p className="flex items-center gap-3 font-display text-[1.125rem] font-bold">
          <span className="relative flex size-3 shrink-0" aria-hidden="true">
            {/* A conventional "online" green: a status colour, always paired with the word Available. */}
            <span className="nx-ping nx-ambient absolute inline-flex size-full rounded-full bg-[#22c55e]" />
            <span className="relative inline-flex size-3 rounded-full bg-[#22c55e]" />
          </span>
          Available
        </p>
        <p className="text-body text-muted-foreground">
          We are available. Reach us on the email addresses or numbers here.
        </p>
      </li>
    </ul>
  );
}
