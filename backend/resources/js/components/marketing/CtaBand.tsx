import { Link } from '@inertiajs/react';
import { ArrowRight } from 'lucide-react';
import { Button } from '@/components/ui/button';
import { Reveal } from '@/components/marketing/Reveal';

export function CtaBand({
    heading,
    copy,
    buttonLabel,
    buttonHref,
}: {
    heading?: string | null;
    copy?: string | null;
    buttonLabel?: string | null;
    buttonHref?: string | null;
}) {
    return (
        <section className="border-t border-divider">
            <div className="mx-auto lg:max-w-[85vw] px-5 py-24 text-center lg:px-8 lg:py-32">
                <Reveal>
                    <h2 className="mx-auto max-w-2xl font-display text-3xl font-semibold tracking-tight sm:text-5xl">
                        {heading || 'Have something worth building?'}
                    </h2>
                </Reveal>
                <Reveal delay={80}>
                    <p className="mx-auto mt-4 max-w-md text-muted">
                        {copy ||
                            "Tell us what you're building. We'll tell you honestly whether we're the right studio for it."}
                    </p>
                </Reveal>
                <Reveal delay={140}>
                    <Button asChild size="lg" className="mt-8">
                        <Link href={buttonHref || '/contact'}>
                            {buttonLabel || 'Start a project'}
                            <ArrowRight size={16} />
                        </Link>
                    </Button>
                </Reveal>
            </div>
        </section>
    );
}
