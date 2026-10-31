import { Reveal } from '@/components/marketing/Reveal';
import { type Testimonial } from '@/types/models';

/**
 * A placement marker, not a content source — the actual quote lives in the
 * project's own polymorphic testimonials (reused from M3), added via the
 * Testimonials admin page. This block just says "show it here" in the
 * story's sequence. Renders nothing if the project has no testimonial yet.
 */
export function TestimonialBlock({ testimonials }: { testimonials: Testimonial[] }) {
    const testimonial = testimonials[0];
    if (!testimonial) return null;

    return (
        <Reveal>
            <figure className="neu rounded-[20px] p-8 sm:p-12">
                <blockquote className="font-display text-2xl font-medium leading-snug tracking-tight sm:text-3xl">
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
    );
}
