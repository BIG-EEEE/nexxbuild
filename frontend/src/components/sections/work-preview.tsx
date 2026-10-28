import Image from "next/image";
import { workFixtures } from "@/config/fixtures";
import { Reveal } from "@/components/motion/reveal";
import { Badge } from "@/components/ui/badge";
import { Card } from "@/components/ui/card";
import { EmptyState } from "@/components/ui/states";
import { Section, SectionHeader } from "@/components/ui/section";

/**
 * Selected work. Until publication permission is recorded (D-09, D-22) the real projects are
 * development fixtures: shown only when `showFixtures` is true (non-production + SHOW_DEV_FIXTURES)
 * and always under an explicit "Development preview" notice. In production the section renders an
 * honest empty state, never a padded or invented portfolio.
 */
export function WorkPreview({ showFixtures }: { showFixtures: boolean }) {
  return (
    <Section id="work" aria-labelledby="work-title" className="pt-0">
      <SectionHeader
        id="work-title"
        title="Selected work"
        description={
          showFixtures
            ? "Products built end to end."
            : "Our portfolio is being prepared for publication."
        }
      />
      {showFixtures ? (
        <>
          <p className="-mt-6 mb-8 flex justify-center">
            <Badge variant="notice">Development preview: fixtures, not published content</Badge>
          </p>
          <ul className="m-0 grid list-none gap-5 p-0 md:grid-cols-2">
            {workFixtures.map((project, i) => (
              <Reveal as="li" key={project.slug} delay={(i % 2) * 0.08}>
                <Card className="flex h-full flex-col">
                  <div className="aspect-[16/10] overflow-hidden bg-background">
                    <Image
                      src={project.image.src}
                      alt={project.image.alt}
                      width={project.image.width}
                      height={project.image.height}
                      sizes="(min-width: 768px) 44vw, 88vw"
                      className="size-full object-cover object-top"
                    />
                  </div>
                  <div className="flex flex-1 flex-col gap-2 px-6 pt-5 pb-6">
                    <p className="text-eyebrow font-semibold tracking-[0.1em] text-highlight uppercase">
                      {project.category}
                    </p>
                    <h3 className="font-display text-[1.6rem] leading-tight font-bold tracking-[-0.02em]">
                      {project.name}
                    </h3>
                    <p className="max-w-[46ch] text-[0.9375rem] text-muted-foreground">
                      {project.summary}
                    </p>
                  </div>
                </Card>
              </Reveal>
            ))}
          </ul>
        </>
      ) : (
        <EmptyState
          title="Case studies are coming soon"
          description="We publish projects only with the client's recorded permission. In the meantime, tell us what you need to build."
        />
      )}
    </Section>
  );
}
