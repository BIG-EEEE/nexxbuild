import { Reveal } from '@/components/marketing/Reveal';
import { type Testimonial } from '@/types/models';

/**
 * Renders nothing when there are no published, featured testimonials —
 * no fabricated quotes, no placeholder "coming soon" card either (M3 §16,
 * §35). The admin can add real ones later; until then this section simply
 * doesn't exist on the page.
 */
export function Testimonials({
    testimonials,
    heading,
}: {
    testimonials: Testimonial[];
    heading?: string | null;
}) {
    if (testimonials.length === 0) return null;

    return (
        <section className="border-t border-divider bg-surface/40">
            <div className="mx-auto lg:max-w-[85vw] px-5 py-20 lg:px-8 lg:py-28">
                <Reveal>
                    <h2 className="font-display text-3xl font-semibold tracking-tight sm:text-4xl">
                        {heading || 'What clients say'}
                    </h2>
                </Reveal>

                <div className="mt-12 grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-3">
                    {testimonials.map((testimonial, i) => (
                        <Reveal key={testimonial.id} delay={i * 60} className="h-full">
                            <figure className="neu flex h-full flex-col justify-between rounded-[16px] p-7">
                                <blockquote className="text-sm leading-relaxed text-ink">
                                    &ldquo;{testimonial.quote}&rdquo;
                                </blockquote>
                                <figcaption className="mt-6">
                                    <p className="font-semibold tracking-tight">{testimonial.author}</p>
                                    <p className="mt-0.5 text-sm text-muted">
                                        {[testimonial.role, testimonial.company].filter(Boolean).join(' · ')}
                                    </p>
                                </figcaption>
                            </figure>
                        </Reveal>
                    ))}
                </div>
            </div>
        </section>
    );
}
