import { useForm, router } from '@inertiajs/react';
import { Trash2 } from 'lucide-react';
import { type FormEvent, useState } from 'react';
import PortalLayout from '@/Layouts/PortalLayout';
import { Button } from '@/components/ui/button';
import { Field } from '@/components/ui/field';
import { Input } from '@/components/ui/input';
import { MediaPicker } from '@/components/media/MediaPicker';

const inputClasses =
    'input-inset h-auto w-full rounded-[12px] border border-divider bg-canvas px-3.5 py-2.5 text-sm text-ink placeholder:text-dim transition-colors focus-visible:border-accent';

interface AdminMarqueeImage {
    id: number;
    path: string;
    alt_text: string | null;
    is_active: boolean;
    order: number;
}

export default function MarqueeImagesIndex({ marqueeImages }: { marqueeImages: AdminMarqueeImage[] }) {
    const [editingId, setEditingId] = useState<number | null>(null);

    const { data, setData, post, put, processing, errors, reset } = useForm({
        path: '',
        alt_text: '',
        is_active: true,
        order: marqueeImages.length,
    });

    function submit(e: FormEvent) {
        e.preventDefault();
        if (editingId) {
            put(`/portal/admin/website/marquee-images/${editingId}`, {
                onSuccess: () => {
                    reset();
                    setEditingId(null);
                },
            });
            return;
        }
        post('/portal/admin/website/marquee-images', { onSuccess: () => reset() });
    }

    function edit(image: AdminMarqueeImage) {
        setEditingId(image.id);
        setData({
            path: image.path,
            alt_text: image.alt_text ?? '',
            is_active: image.is_active,
            order: image.order,
        });
    }

    function cancelEdit() {
        setEditingId(null);
        reset();
    }

    function toggleActive(image: AdminMarqueeImage) {
        router.put(
            `/portal/admin/website/marquee-images/${image.id}`,
            { path: image.path, alt_text: image.alt_text, is_active: !image.is_active, order: image.order },
            { preserveScroll: true },
        );
    }

    function destroy(image: AdminMarqueeImage) {
        if (!confirm('Remove this image from the scroller?')) return;
        router.delete(`/portal/admin/website/marquee-images/${image.id}`, { preserveScroll: true });
    }

    return (
        <PortalLayout>
            <h1 className="font-display text-2xl font-semibold tracking-tight">Homepage scroller</h1>
            <p className="mt-1 text-sm text-muted">
                Drives the scrolling image band on the homepage. Upload images under{' '}
                <code className="text-xs">/images/marquee/</code> first, then register the path here — only
                active images show, in this order.
            </p>

            <form onSubmit={submit} className="neu mt-8 grid gap-4 rounded-[16px] p-6 sm:grid-cols-4">
                <div className="sm:col-span-2">
                    <MediaPicker
                        label="Image"
                        value={data.path}
                        onChange={(path) => setData('path', path)}
                        error={errors.path}
                    />
                </div>
                <Field label="Alt text" htmlFor="mq_alt" error={errors.alt_text}>
                    <Input
                        id="mq_alt"
                        className={inputClasses}
                        value={data.alt_text}
                        onChange={(e) => setData('alt_text', e.target.value)}
                    />
                </Field>
                <Field label="Order" htmlFor="mq_order" error={errors.order}>
                    <Input
                        id="mq_order"
                        type="number"
                        min={0}
                        className={inputClasses}
                        value={data.order}
                        onChange={(e) => setData('order', Number(e.target.value))}
                    />
                </Field>
                <div className="flex items-end gap-2">
                    <Button type="submit" disabled={processing} className="w-full justify-center">
                        {editingId ? 'Save' : 'Add'}
                    </Button>
                    {editingId && (
                        <Button type="button" variant="ghost" onClick={cancelEdit}>
                            Cancel
                        </Button>
                    )}
                </div>
            </form>

            <div className="neu mt-6 divide-y divide-divider rounded-[16px]">
                {marqueeImages.length === 0 && (
                    <p className="p-6 text-sm text-muted">
                        No images yet — the homepage scroller stays hidden until you add some.
                    </p>
                )}
                {marqueeImages.map((image) => (
                    <div key={image.id} className="flex items-center justify-between gap-4 p-4">
                        <div className="flex min-w-0 items-center gap-4">
                            <div className="h-14 w-14 shrink-0 overflow-hidden rounded-[10px] bg-canvas">
                                <img src={image.path} alt="" className="h-full w-full object-cover" />
                            </div>
                            <div className="min-w-0">
                                <p className="truncate text-sm font-medium">{image.path}</p>
                                <p className="text-xs text-dim">
                                    {image.alt_text || 'No alt text'} · order {image.order}
                                </p>
                            </div>
                        </div>
                        <div className="flex shrink-0 items-center gap-2">
                            <button
                                type="button"
                                onClick={() => toggleActive(image)}
                                className={`rounded-full border px-3 py-1 text-xs transition-colors ${
                                    image.is_active
                                        ? 'border-accent bg-accent/10 text-accent'
                                        : 'border-divider text-dim hover:text-ink'
                                }`}
                            >
                                {image.is_active ? 'Active' : 'Hidden'}
                            </button>
                            <button
                                type="button"
                                onClick={() => edit(image)}
                                className="rounded-full border border-divider px-3 py-1 text-xs text-muted hover:text-ink"
                            >
                                Edit
                            </button>
                            <button
                                type="button"
                                onClick={() => destroy(image)}
                                className="flex h-8 w-8 items-center justify-center rounded-full text-dim hover:bg-canvas hover:text-red-500"
                                aria-label="Delete image"
                            >
                                <Trash2 size={15} />
                            </button>
                        </div>
                    </div>
                ))}
            </div>
        </PortalLayout>
    );
}
