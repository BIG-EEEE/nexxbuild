import { router, useForm } from '@inertiajs/react';
import { Trash2 } from 'lucide-react';
import { Button } from '@/components/ui/button';
import { Field } from '@/components/ui/field';
import { Input } from '@/components/ui/input';
import { MediaPicker } from '@/components/media/MediaPicker';
import { type ProjectMedia } from '@/types/models';

const inputClasses =
    'input-inset h-auto w-full rounded-[12px] border border-divider bg-canvas px-3.5 py-2.5 text-sm text-ink placeholder:text-dim transition-colors focus-visible:border-accent';

export function MediaManager({ projectSlug, media }: { projectSlug: string; media: ProjectMedia[] }) {
    const { data, setData, post, processing, errors, reset } = useForm({
        path: '',
        type: 'screenshot' as ProjectMedia['type'],
        alt_text: '',
        caption: '',
        order: media.length,
    });

    function submit() {
        post(`/portal/admin/website/projects/${projectSlug}/media`, {
            preserveScroll: true,
            onSuccess: () => reset('path', 'alt_text', 'caption'),
        });
    }

    function remove(mediaId: number) {
        if (!confirm('Remove this image?')) return;
        router.delete(`/portal/admin/website/projects/${projectSlug}/media/${mediaId}`, {
            preserveScroll: true,
        });
    }

    return (
        <div className="flex flex-col gap-4">
            <p className="text-sm text-muted">
                Gallery images for this project, in order — pick from the Media Library or upload new ones.
            </p>

            {media.length > 0 && (
                <div className="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                    {media.map((item) => (
                        <div key={item.id} className="neu-subtle overflow-hidden rounded-[14px]">
                            <div className="aspect-video w-full bg-canvas">
                                <img
                                    src={item.type === 'video' ? item.path.replace(/\.mp4$/i, '.jpg') : item.path}
                                    alt={item.alt_text ?? ''}
                                    className="h-full w-full object-cover"
                                    loading="lazy"
                                />
                            </div>
                            <div className="flex items-center justify-between gap-2 p-3">
                                <div className="min-w-0">
                                    <p className="truncate text-xs text-dim">{item.path}</p>
                                    <p className="text-[11px] uppercase tracking-wider text-dim">
                                        {item.type}
                                    </p>
                                </div>
                                <button
                                    type="button"
                                    onClick={() => remove(item.id)}
                                    className="flex h-7 w-7 shrink-0 items-center justify-center rounded-full text-dim hover:bg-canvas hover:text-red-500"
                                    aria-label="Remove image"
                                >
                                    <Trash2 size={14} />
                                </button>
                            </div>
                        </div>
                    ))}
                </div>
            )}

            {/*
                Deliberately a <div>, not a <form> — this is rendered inside
                Projects/Form.tsx's own outer <form> (one <form> per HTML
                tab is invalid nesting), and a nested submit event used to
                bubble up and trigger the outer Project save instead of
                this one, silently discarding whatever image was picked
                (M-final-hardening bug: "add media, page refreshes, media
                never shows up").
            */}
            <div className="neu-subtle grid gap-4 rounded-[14px] p-5 sm:grid-cols-2">
                <div className="sm:col-span-2">
                    <MediaPicker
                        label="Image"
                        value={data.path}
                        onChange={(path) => setData('path', path)}
                        error={errors.path}
                    />
                </div>
                <Field label="Type" htmlFor="media_type">
                    <select
                        id="media_type"
                        className={inputClasses}
                        value={data.type}
                        onChange={(e) => setData('type', e.target.value as ProjectMedia['type'])}
                    >
                        <option value="screenshot">Screenshot</option>
                        <option value="logo">Logo</option>
                        <option value="video">Video</option>
                    </select>
                </Field>
                <Field label="Alt text" htmlFor="media_alt" error={errors.alt_text}>
                    <Input
                        id="media_alt"
                        className={inputClasses}
                        value={data.alt_text}
                        onChange={(e) => setData('alt_text', e.target.value)}
                    />
                </Field>
                <Field label="Caption (optional)" htmlFor="media_caption" error={errors.caption}>
                    <Input
                        id="media_caption"
                        className={inputClasses}
                        value={data.caption}
                        onChange={(e) => setData('caption', e.target.value)}
                    />
                </Field>
                <div className="sm:col-span-2">
                    <Button type="button" size="sm" disabled={processing} onClick={submit}>
                        Add image
                    </Button>
                </div>
            </div>
        </div>
    );
}
