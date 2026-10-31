import { Breadcrumbs } from "@/components/content/breadcrumbs";
import { Icon3d } from "@/components/content/icon-3d";
import { Container } from "@/components/ui/container";
import { Heading } from "@/components/ui/heading";

/**
 * Contact opening: a Deep Teal panel with the title, one 3D chat bubble that says "get in
 * touch", the words "Get in Touch" set vertically and outlined on
 * the far right edge, and a breadcrumb tab cut into the bottom-right corner. Every decoration is
 * aria-hidden; the heading and the breadcrumb carry the meaning.
 */
export function ContactHero() {
  return (
    <section aria-labelledby="contact-title" className="pt-4 pb-14 md:pt-6 md:pb-20">
      <Container>
        <div className="relative isolate overflow-hidden rounded-[22px] bg-teal-deep text-white">
          <div className="relative z-10 flex min-h-[25rem] flex-col justify-end gap-6 p-7 pb-24 md:min-h-[30rem] md:p-12 md:pb-28">
            <p className="inline-flex w-fit items-center rounded-full bg-white/15 px-4 py-1.5 text-label font-semibold">
              Start a project
            </p>
            <Heading id="contact-title" level={1} size="display" className="max-w-[14ch]">
              Let&rsquo;s build something meaningful.
            </Heading>
            <p className="max-w-[44ch] text-lead text-white/85">
              Tell us what you need to build. The more you share, the better we can say what we
              would do.
            </p>
          </div>

          <div aria-hidden="true" className="pointer-events-none absolute inset-0 z-0">
            {/* Desktop: centred in the open space beside the title (about 63% across, 43% down). */}
            <div className="absolute top-3 right-3 md:top-[43%] md:right-auto md:left-[63%] md:-translate-x-1/2 md:-translate-y-1/2">
              <Icon3d
                name="chat-text"
                size={320}
                float
                tilt={-6}
                priority
                className="w-[8.5rem]! md:w-[16rem]! lg:w-[20rem]!"
              />
            </div>
            <span
              data-decorative
              className="absolute top-12 right-5 hidden rotate-180 font-display text-[3rem] leading-none font-bold tracking-[-0.02em] whitespace-nowrap text-transparent [-webkit-text-stroke:1.5px_rgb(255_255_255/0.7)] [writing-mode:vertical-rl] md:block lg:text-[3.5rem]"
            >
              Get in Touch
            </span>
          </div>

          <div className="absolute right-0 bottom-0 z-20 rounded-tl-[22px] bg-background px-6 pt-4 pb-0 md:px-8 md:pt-5">
            <Breadcrumbs
              className="pb-4 md:pb-5"
              items={[
                { name: "Home", href: "/" },
                { name: "Start a project", href: "/contact" },
              ]}
            />
          </div>
        </div>
      </Container>
    </section>
  );
}
