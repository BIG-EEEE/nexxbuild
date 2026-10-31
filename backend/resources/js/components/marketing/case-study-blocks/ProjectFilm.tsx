import { Reveal } from '@/components/marketing/Reveal';
import { type ProjectMedia } from '@/types/models';

/* A project's films (media rows of type "video"): poster first, nothing loaded until play.
   The poster is the video's path with .jpg in place of .mp4. */
export function ProjectFilm({ media }: { media: ProjectMedia[] }) {
    const films = media.filter((m) => m.type === 'video');
    if (films.length === 0) return null;

    return (
        <section className="mx-auto w-full px-5 pt-10 sm:px-6 lg:max-w-[85vw] lg:px-8 lg:pt-14">
            <div className="flex flex-col gap-10">
                {films.map((film) => (
                    <Reveal key={film.id}>
                        <figure>
                            <p className="text-xs font-semibold uppercase tracking-wider text-dim">
                                {film.caption ?? 'Watch the film'}
                            </p>
                            <div className="neu mt-4 aspect-video w-full overflow-hidden rounded-[20px] bg-black">
                                <video
                                    className="h-full w-full"
                                    controls
                                    playsInline
                                    preload="none"
                                    poster={film.path.replace(/\.mp4$/i, '.jpg')}
                                    aria-label={film.alt_text ?? 'Project film'}
                                >
                                    <source src={film.path} type="video/mp4" />
                                </video>
                            </div>
                        </figure>
                    </Reveal>
                ))}
            </div>
        </section>
    );
}
