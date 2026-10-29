import { useCallback, useEffect, useRef, useState } from 'react';
import { ImagePlus, Loader2, Search, X } from 'lucide-react';
import { Dialog, DialogContent, DialogDescription, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { Button } from '@/components/ui/button';
import { MediaThumb } from '@/components/media/MediaThumb';
import { MediaDropzone, UploadQueueList } from '@/components/media/MediaUploadQueue';
import { useMediaUploadQueue } from '@/lib/useMediaUploadQueue';
import { type MediaItem, type Paginated } from '@/types/models';

const inputClasses =
    'input-inset h-auto w-full rounded-[12px] border border-divider bg-canvas px-3.5 py-2.5 text-sm text-ink placeholder:text-dim transition-colors focus-visible:border-accent';

async function fetchJson<T>(url: string): Promise<T> {
    const response = await fetch(url, { headers: { Accept: 'application/json' } });
    return response.json() as Promise<T>;
}

function PickerDialog({
    open,
    onOpenChange,
    onSelect,
}: {
    open: boolean;
    onOpenChange: (open: boolean) => void;
    onSelect: (item: MediaItem) => void;
}) {
    const [page, setPage] = useState<Paginated<MediaItem> | null>(null);
    const [loading, setLoading] = useState(false);
    const [search, setSearch] = useState('');
    const [maxUploadBytes, setMaxUploadBytes] = useState<number | null>(null);

    const justOpened = useRef(false);

    const load = useCallback(
        (url?: string) => {
            setLoading(true);
            const target = url ?? `/portal/admin/media-picker?search=${encodeURIComponent(search)}`;
            fetchJson<Paginated<MediaItem>>(target)
                .then(setPage)
                .finally(() => setLoading(false));
        },
        [search],
    );

    const queue = useMediaUploadQueue({
        url: '/portal/admin/media-picker/upload',
        maxUploadBytes,
        concurrency: 3,
        // A fresh upload must behave exactly like clicking an existing
        // thumbnail — select it into the field and close the dialog.
        // Previously this only refreshed the grid, leaving whatever field
        // opened the picker completely untouched (M-final-hardening bug:
        // uploading a new image silently never attached to anything).
        onSuccess: (item) => {
            onSelect(item);
            onOpenChange(false);
        },
    });

    useEffect(() => {
        if (!open) return;
        justOpened.current = true;
        // Fetching on open, not deriving state from props — the pattern
        // this lint rule targets is synchronous setState from render
        // inputs, not an async load kicked off by a dialog opening.
        // eslint-disable-next-line react-hooks/set-state-in-effect
        load();
        fetchJson<{ upload: { effective_max_file_bytes: number } }>('/portal/admin/media-capabilities')
            .then((caps) => setMaxUploadBytes(caps.upload.effective_max_file_bytes))
            .catch(() => {});
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [open]);

    useEffect(() => {
        if (!open) return;
        // The effect above already fired for the open-with-empty-search
        // case — skip the redundant duplicate fetch on mount, only debounce
        // actual search edits.
        if (justOpened.current) {
            justOpened.current = false;
            return;
        }
        const timeout = setTimeout(() => load(), 250);
        return () => clearTimeout(timeout);
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [search]);

    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            <DialogContent size="lg">
                <DialogHeader>
                    <DialogTitle>Choose media</DialogTitle>
                    <DialogDescription>Select an existing image, or upload a new one.</DialogDescription>
                </DialogHeader>

                <div className="flex flex-col gap-4">
                    <div className="relative">
                        <Search size={15} className="absolute left-3.5 top-1/2 -translate-y-1/2 text-dim" />
                        <input
                            type="search"
                            value={search}
                            onChange={(e) => setSearch(e.target.value)}
                            placeholder="Search media…"
                            className={`${inputClasses} pl-9`}
                        />
                    </div>

                    <div>
                        <MediaDropzone onFiles={(files) => queue.addFiles(files)} />
                        <UploadQueueList
                            items={queue.items}
                            onRetry={queue.retry}
                            onCancel={queue.cancel}
                            onDismiss={queue.dismiss}
                        />
                    </div>

                    <div className="max-h-[50vh] overflow-y-auto">
                        {loading && (
                            <div className="flex items-center justify-center py-16 text-dim">
                                <Loader2 size={20} className="animate-spin" />
                            </div>
                        )}

                        {!loading && page?.data.length === 0 && (
                            <div className="py-16 text-center">
                                <p className="text-sm font-medium">No media yet</p>
                                <p className="mt-1 text-sm text-muted">
                                    Upload your first image to start building the library.
                                </p>
                            </div>
                        )}

                        {!loading && page && page.data.length > 0 && (
                            <div className="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-4">
                                {page.data.map((item) => (
                                    <MediaThumb
                                        key={item.id}
                                        item={item}
                                        onClick={() => {
                                            onSelect(item);
                                            onOpenChange(false);
                                        }}
                                    />
                                ))}
                            </div>
                        )}
                    </div>

                    {page && page.last_page > 1 && (
                        <div className="flex flex-wrap items-center justify-center gap-1.5">
                            {page.links.map((link, i) => (
                                <button
                                    key={i}
                                    type="button"
                                    disabled={!link.url}
                                    onClick={() => link.url && load(link.url)}
                                    dangerouslySetInnerHTML={{ __html: link.label }}
                                    className={`flex h-8 min-w-8 items-center justify-center rounded-full px-2 text-xs transition-colors disabled:opacity-30 ${
                                        link.active
                                            ? 'bg-accent text-accent-ink'
                                            : 'text-muted hover:text-ink'
                                    }`}
                                />
                            ))}
                        </div>
                    )}
                </div>
            </DialogContent>
        </Dialog>
    );
}

/**
 * The one reusable media field for every CMS form (M6 §3) — writes the
 * chosen record's public path back via onChange, same string shape every
 * image column already expects, so no schema migration was needed to wire
 * this into Projects/Services/Marquee/Testimonials.
 */
export function MediaPicker({
    label,
    value,
    onChange,
    error,
}: {
    label: string;
    value: string;
    onChange: (path: string) => void;
    error?: string;
}) {
    const [open, setOpen] = useState(false);

    return (
        <div>
            {label && <p className="mb-2 text-sm font-medium text-ink">{label}</p>}
            <div className="flex items-center gap-3">
                <div className="flex h-16 w-16 shrink-0 items-center justify-center overflow-hidden rounded-[10px] border border-divider bg-canvas">
                    {value ? (
                        <img src={value} alt="" className="h-full w-full object-cover" />
                    ) : (
                        <ImagePlus size={16} className="text-dim" />
                    )}
                </div>
                <div className="flex flex-wrap gap-2">
                    <Button type="button" variant="secondary" size="sm" onClick={() => setOpen(true)}>
                        {value ? 'Change' : 'Choose from library'}
                    </Button>
                    {value && (
                        <Button type="button" variant="ghost" size="sm" onClick={() => onChange('')}>
                            <X size={14} />
                            Remove
                        </Button>
                    )}
                </div>
            </div>
            {error && <p className="mt-1.5 text-xs text-red-500">{error}</p>}

            <PickerDialog open={open} onOpenChange={setOpen} onSelect={(item) => onChange(item.path)} />
        </div>
    );
}
