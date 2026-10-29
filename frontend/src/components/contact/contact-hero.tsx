import Image from "next/image";
import { Breadcrumbs } from "@/components/content/breadcrumbs";
import { Container } from "@/components/ui/container";
import { Heading } from "@/components/ui/heading";

/**
 * Contact opening: a Deep Teal panel with the title, a cluster of the brand's 3D icons, a vertical
 * outlined word on the right edge and a breadcrumb tab cut into the bottom-right corner. Every
 * decoration is aria-hidden; the heading and the breadcrumb carry the meaning.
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
            <Image
              src="/3d/rocket.webp"
              alt=""
              width={400}
              height={400}
              unoptimized
              priority
              className="absolute -top-2 right-6 w-40 rotate-[8deg] md:top-6 md:right-40 md:w-72"
            />
            <Image
              src="/3d/puzzle.webp"
              alt=""
              width={400}
              height={400}
              unoptimized
              className="absolute top-40 right-1 hidden w-32 -rotate-6 md:block lg:top-44 lg:right-24 lg:w-44"
            />
            <Image
              src="/3d/key.webp"
              alt=""
              width={400}
              height={400}
              unoptimized
              className="absolute top-2 right-[28rem] hidden w-28 rotate-[-12deg] lg:block"
            />
            <Image
              src="/3d/target.webp"
              alt=""
              width={400}
              height={400}
              unoptimized
              className="absolute right-[26rem] bottom-8 hidden w-32 rotate-6 xl:block"
            />
            <span
              data-decorative
              className="absolute top-0 right-4 hidden h-full rotate-180 items-center font-display text-[7.5rem] leading-none font-bold tracking-[-0.03em] text-transparent [-webkit-text-stroke:1.5px_rgb(255_255_255/0.35)] [writing-mode:vertical-rl] lg:flex"
            >
              Contact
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
