import { Breadcrumbs } from "@/components/content/breadcrumbs";
import { Icon3d } from "@/components/content/icon-3d";
import { Container } from "@/components/ui/container";
import { Heading } from "@/components/ui/heading";

/**
 * Contact opening: a Deep Teal panel with the title, 3D icons that say "get in touch" (a chat
 * bubble, a letter, a ringing phone), the words "Get in Touch" set vertically and outlined on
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
            {/* One cluster, level with the heading block: the three icons sit on a ring. */}
            <div className="absolute top-3 right-3 md:top-auto md:right-24 md:bottom-28 xl:right-32 xl:h-[20rem] xl:w-[26rem]">
              <Icon3d
                name="chat-text"
                size={200}
                float
                tilt={-6}
                priority
                className="w-[8.5rem]! md:w-[12.5rem]! xl:absolute xl:top-[3.75rem] xl:left-[13.6rem]"
              />
              <Icon3d
                name="mail"
                size={120}
                float
                tilt={10}
                delay={1.3}
                className="absolute top-[0.3rem] left-[5.8rem] hidden xl:block"
              />
              <Icon3d
                name="call"
                size={110}
                float
                tilt={-8}
                delay={2.2}
                className="absolute top-[12.5rem] left-[6.1rem] hidden xl:block"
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
