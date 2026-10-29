import PublicLayout from '@/Layouts/PublicLayout';
import { Seo } from '@/components/marketing/Seo';
import { Reveal } from '@/components/marketing/Reveal';
import { PublicForm } from '@/components/forms/PublicForm';
import { type HydratedForm } from '@/types/forms';

/**
 * The project-requirements/client-discovery intake's own dedicated page
 * (M17.2) — same convention as Public/Contact.tsx, posting through the
 * generic Form Builder submission endpoint. A guest and a signed-in
 * client land on exactly the same page; FormSubmissionController::store
 * associates the submission with the client automatically when they're
 * authenticated, no separate "client version" of this page needed.
 */
export default function StartProject({ form }: { form: HydratedForm | null }) {
    return (
        <PublicLayout>
            <Seo
                title="Start a Project"
                description="Tell us what you're building — pick a project type and answer only the questions relevant to it, so we can start with a clear, complete picture."
                path="/start-a-project"
            />

            <section className="mx-auto max-w-3xl px-5 py-16 sm:py-20">
                <Reveal>
                    <div className="mb-8 text-center">
                        <p className="text-xs font-semibold uppercase tracking-wider text-accent">Let's build something</p>
                        <h1 className="mt-2 font-display text-3xl font-semibold tracking-tight sm:text-4xl">Start a Project</h1>
                        <p className="mx-auto mt-3 max-w-xl text-muted">
                            Tell us what you want to build. Pick a project type and we'll only ask what's relevant — no
                            blank-page guesswork, and nothing you don't need to answer.
                        </p>
                    </div>
                </Reveal>

                <Reveal delay={80}>
                    {form ? (
                        <div className="not-prose neu rounded-[16px] p-5 sm:p-8">
                            <PublicForm form={form} />
                        </div>
                    ) : (
                        <div className="not-prose rounded-[16px] border border-divider p-8 text-center text-muted">
                            This form isn't available right now. Please{' '}
                            <a href="/contact" className="font-medium text-accent hover:underline">
                                get in touch
                            </a>{' '}
                            instead.
                        </div>
                    )}
                </Reveal>
            </section>
        </PublicLayout>
    );
}
