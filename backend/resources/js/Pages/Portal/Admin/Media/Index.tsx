import { router } from '@inertiajs/react';
import { Loader2, RefreshCw, Search, Trash2 } from 'lucide-react';
import { useMemo, useState, type FormEvent } from 'react';
import PortalLayout from '@/Layouts/PortalLayout';
import { Button } from '@/components/ui/button';
import { Field } from '@/components/ui/field';
import { Input } from '@/components/ui/input';
import { Dialog, DialogContent, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { MediaThumb } from '@/components/media/MediaThumb';
import { MediaDropzone, UploadQueueList } from '@/components/media/MediaUploadQueue';
import { useMediaUploadQueue } from '@/lib/useMediaUploadQueue';
import { formatBytes } from '@/lib/formatBytes';
import { type MediaItem, type Paginated } from '@/types/models';

type MediaCapabilities = {
    upload: { effective_max_file_bytes: number; effective_max_file_label: string };
};

const inputClasses =
    'input-inset h-auto w-full rounded-[12px] border border-divider bg-canvas px-3.5 py-2.5 text-sm text-ink placeholder:text-dim transition-colors focus-visible:border-accent';

const TYPES = [
    { value: 'all', label: 'All' },
    { value: 'image', label: 'Images' },
];

const SORTS = [
    { value: 'newest', label: 'Newest' },
    { value: 'name', label: 'Name' },
    { value: 'size', label: 'Size' },
];

export default function MediaIndex({
    media,
    filters,
    capabilities,
}: {
    media: Paginated<MediaItem>;
    filters: { search?: string; type?: string; sort?: string };
    capabilities: MediaCapabilities;
}) {
    const [search, setSearch] = useState(filters.search ?? '');
    const [editing, setEditing] = useState<MediaItem | null>(null);
    // New uploads land here immediately (Phase 9 — no full page reload);
    // `media.data` still drives everything else (search/sort/pagination).
    const [freshlyUploaded, setFreshlyUploaded] = useState<MediaItem[]>([]);
    const maxUploadBytes = capabilities.upload.effective_max_file_bytes;

    const queue = useMediaUploadQueue({
        url: '/portal/admin/media-picker/upload',
        maxUploadBytes,
        concurrency: 3,
        onSuccess: (item) => setFreshlyUploaded((prev) => [item, ...prev]),
    });

    const items = useMemo(() => {
        const existingIds = new Set(media.data.map((m) => m.id));
        return [...freshlyUploaded.filter((m) => !existingIds.has(m.id)), ...media.data];
    }, [freshlyUploaded, media.data]);

    function applyFilters(next: Partial<{ search: string; type: string; sort: string }>) {
        router.get(
            '/portal/admin/media',
            { search, type: filters.type ?? 'all', sort: filters.sort ?? 'newest', ...next },
            { preserveState: true, replace: true },
        );
    }

    function destroy(item: MediaItem) {
        if (!confirm(`Delete "${item.original_filename}"?`)) return;
        setFreshlyUploaded((prev) => prev.filter((m) => m.id !== item.id));
        router.delete(`/portal/admin/media/${item.id}`, { preserveScroll: true, only: ['media'] });
    }

    return (
        <PortalLayout>
            <div className="flex flex-wrap items-start justify-between gap-4">
                <div>
                    <h1 className="font-display text-2xl font-semibold tracking-tight">Media Library</h1>
                    <p className="mt-1 text-sm text-muted">
                        Every image used across the site lives here — projects, services, the homepage
                        scroller, and anything else with a Media Picker. Maximum file size:{' '}
                        {capabilities.upload.effective_max_file_label}.
                    </p>
                </div>
            </div>

            <div className="mt-4">
                <MediaDropzone onFiles={(files) => queue.addFiles(files)} />
                <UploadQueueList
                    items={queue.items}
                    onRetry={queue.retry}
                    onCancel={queue.cancel}
                    onDismiss={queue.dismiss}
                />
            </div>

            <div className="mt-6 flex flex-wrap items-center gap-3">
                <form
                    onSubmit={(e: FormEvent) => {
                        e.preventDefault();
                        applyFilters({ search });
                    }}
                    className="relative min-w-[220px] flex-1"
                >
                    <Search size={15} className="absolute left-3.5 top-1/2 -translate-y-1/2 text-dim" />
                    <input
                        type="search"
                        value={search}
                        onChange={(e) => setSearch(e.target.value)}
                        placeholder="Search media…"
                        className={`${inputClasses} pl-9`}
                    />
                </form>

                <div className="flex items-center gap-1 rounded-full border border-divider p-1">
                    {TYPES.map((t) => (
                        <button
                            key={t.value}
                            type="button"
                            onClick={() => applyFilters({ type: t.value })}
                            className={`rounded-full px-3 py-1.5 text-xs font-medium transition-colors ${
                                (filters.type ?? 'all') === t.value
                                    ? 'bg-accent text-accent-ink'
                                    : 'text-muted hover:text-ink'
                            }`}
                        >
                            {t.label}
                        </button>
                    ))}
                </div>

                <select
                    value={filters.sort ?? 'newest'}
                    onChange={(e) => applyFilters({ sort: e.target.value })}
                    className={`${inputClasses} w-auto`}
                >
                    {SORTS.map((s) => (
                        <option key={s.value} value={s.value}>
                            Sort: {s.label}
                        </option>
                    ))}
                </select>
            </div>

            {items.length === 0 && (
                <div className="mt-10 rounded-[16px] border border-dashed border-divider py-20 text-center">
                    <p className="font-medium">No media yet</p>
                    <p className="mt-1 text-sm text-muted">
                        Upload your first image to start building the site.
                    </p>
                </div>
            )}

            {items.length > 0 && (
                <div className="mt-6 grid grid-cols-3 gap-2 sm:grid-cols-4 sm:gap-4 md:grid-cols-5 lg:grid-cols-6 xl:grid-cols-8">
                    {items.map((item) => (
                        <div key={item.id} className="group relative">
                            <MediaThumb item={item} onClick={() => setEditing(item)} />
                            <button
                                type="button"
                                onClick={(e) => {
                                    e.stopPropagation();
                                    destroy(item);
                                }}
                                aria-label={`Delete ${item.original_filename}`}
                                className="absolute right-2 top-2 flex h-7 w-7 items-center justify-center rounded-full bg-canvas/90 text-dim opacity-0 backdrop-blur-sm transition-opacity hover:text-red-500 focus-visible:opacity-100 group-hover:opacity-100"
                            >
                                <Trash2 size={13} />
                            </button>
                        </div>
                    ))}
                </div>
            )}

            {media.last_page > 1 && (
                <div className="mt-8 flex flex-wrap items-center justify-center gap-1.5">
                    {media.links.map((link, i) => (
                        <button
                            key={i}
                            type="button"
                            disabled={!link.url}
                            onClick={() => link.url && router.get(link.url, {}, { preserveState: true })}
                            dangerouslySetInnerHTML={{ __html: link.label }}
                            className={`flex h-9 min-w-9 items-center justify-center rounded-full px-2 text-sm transition-colors disabled:opacity-30 ${
                                link.active ? 'bg-accent text-accent-ink' : 'text-muted hover:text-ink'
                            }`}
                        />
                    ))}
                </div>
            )}

            <Dialog
                open={editing !== null}
                onOpenChange={(open) => {
                    if (!open) setEditing(null);
                }}
            >
                {editing && (
                    <MediaEditForm
                        key={editing.id}
                        media={editing}
                        onClose={() => setEditing(null)}
                        onReprocessed={(updated) => {
                            setEditing(updated);
                            setFreshlyUploaded((prev) => prev.map((m) => (m.id === updated.id ? updated : m)));
                            router.reload({ only: ['media'] });
                        }}
                    />
                )}
            </Dialog>
        </PortalLayout>
    );
}

const STATUS_LABEL: Record<MediaItem['processing_status'], string> = {
    PENDING: 'Pending optimization',
    PROCESSING: 'Optimizing…',
    COMPLETED: 'Optimized',
    FAILED: 'Optimization failed',
    SKIPPED: 'Not applicable',
};

const STATUS_DOT: Record<MediaItem['processing_status'], string> = {
    PENDING: 'bg-amber-500',
    PROCESSING: 'bg-blue-500',
    COMPLETED: 'bg-emerald-500',
    FAILED: 'bg-red-500',
    SKIPPED: 'bg-dim',
};

function getCsrfToken(): string {
    return document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') ?? '';
}

function MediaEditForm({
    media,
    onClose,
    onReprocessed,
}: {
    media: MediaItem;
    onClose: () => void;
    onReprocessed: (updated: MediaItem) => void;
}) {
    const [values, setValues] = useState({
        alt_text: media.alt_text ?? '',
        title: media.title ?? '',
        caption: media.caption ?? '',
    });
    const [processing, setProcessing] = useState(false);
    const [reprocessing, setReprocessing] = useState(false);

    function submit(e: FormEvent) {
        e.preventDefault();
        setProcessing(true);
        router.put(`/portal/admin/media/${media.id}`, values, {
            preserveScroll: true,
            onFinish: () => {
                setProcessing(false);
                onClose();
            },
        });
    }

    async function reprocess() {
        setReprocessing(true);
        const response = await fetch(`/portal/admin/media/${media.id}/reprocess`, {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': getCsrfToken(), Accept: 'application/json' },
        });
        setReprocessing(false);
        if (response.ok) {
            onReprocessed((await response.json()) as MediaItem);
        }
    }

    const variantCount = media.variants ? Object.keys(media.variants).length : 0;
    const formats = media.variants ? Object.values(media.variants) : [];
    const hasWebp = formats.some((v) => v.webp);
    const hasAvif = formats.some((v) => v.avif);
    const savingsPercent =
        media.optimized_size && media.size ? Math.round((1 - media.optimized_size / media.size) * 100 * 10) / 10 : null;

    return (
        <DialogContent size="md">
            <DialogHeader>
                <DialogTitle>Edit media</DialogTitle>
            </DialogHeader>

            <div className="flex flex-col gap-5">
                <div className="flex items-center gap-4">
                    <div className="h-20 w-20 shrink-0 overflow-hidden rounded-[12px] border border-divider bg-canvas">
                        <img src={media.path} alt="" className="h-full w-full object-cover" />
                    </div>
                    <div className="min-w-0 text-sm">
                        <p className="truncate font-medium">{media.original_filename}</p>
                        <p className="mt-0.5 text-dim">
                            {formatBytes(media.size)}
                            {media.width && media.height ? ` · ${media.width}×${media.height}` : ''}
                        </p>
                        {media.in_use && (
                            <p className="mt-1 text-xs text-accent">Currently used elsewhere on the site</p>
                        )}
                    </div>
                </div>

                <div className="rounded-[12px] border border-divider p-4 text-sm">
                    <div className="flex items-center justify-between gap-3">
                        <div className="flex items-center gap-2">
                            <span className={`h-2 w-2 rounded-full ${STATUS_DOT[media.processing_status]}`} />
                            <span className="font-medium">{STATUS_LABEL[media.processing_status]}</span>
                        </div>
                        <button
                            type="button"
                            onClick={reprocess}
                            disabled={reprocessing || media.processing_status === 'PROCESSING'}
                            className="flex items-center gap-1.5 rounded-full border border-divider px-3 py-1.5 text-xs font-medium text-muted transition-colors hover:text-ink disabled:opacity-50"
                        >
                            {reprocessing ? (
                                <Loader2 size={13} className="animate-spin" />
                            ) : (
                                <RefreshCw size={13} />
                            )}
                            Reprocess
                        </button>
                    </div>

                    {media.processing_status === 'FAILED' && media.processing_error && (
                        <p className="mt-2 text-xs text-red-500">{media.processing_error}</p>
                    )}

                    {media.processing_status === 'COMPLETED' && (
                        <dl className="mt-3 grid grid-cols-2 gap-y-1.5 text-xs text-muted">
                            <dt>Optimized size</dt>
                            <dd className="text-right text-ink">
                                {media.optimized_size ? formatBytes(media.optimized_size) : '—'}
                            </dd>
                            <dt>Savings</dt>
                            <dd className="text-right text-emerald-500">
                                {savingsPercent != null ? `${savingsPercent}% smaller` : '—'}
                            </dd>
                            <dt>Formats</dt>
                            <dd className="text-right text-ink">
                                WebP {hasWebp ? '✓' : '—'} · AVIF {hasAvif ? '✓' : '—'}
                            </dd>
                            <dt>Variants generated</dt>
                            <dd className="text-right text-ink">{variantCount}</dd>
                        </dl>
                    )}
                </div>

                <form onSubmit={submit} className="flex flex-col gap-4">
                    <Field label="Alt text" htmlFor="edit_alt">
                        <Input
                            id="edit_alt"
                            className={inputClasses}
                            value={values.alt_text}
                            onChange={(e) => setValues((v) => ({ ...v, alt_text: e.target.value }))}
                        />
                    </Field>
                    <Field label="Title (optional)" htmlFor="edit_title">
                        <Input
                            id="edit_title"
                            className={inputClasses}
                            value={values.title}
                            onChange={(e) => setValues((v) => ({ ...v, title: e.target.value }))}
                        />
                    </Field>
                    <Field label="Caption (optional)" htmlFor="edit_caption">
                        <Input
                            id="edit_caption"
                            className={inputClasses}
                            value={values.caption}
                            onChange={(e) => setValues((v) => ({ ...v, caption: e.target.value }))}
                        />
                    </Field>
                    <Button type="submit" disabled={processing} className="justify-center">
                        Save changes
                    </Button>
                </form>
            </div>
        </DialogContent>
    );
}
