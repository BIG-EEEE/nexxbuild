import { CircleAlert, CircleCheck, CloudUpload, Loader2, RotateCcw, X } from 'lucide-react';
import { useRef, useState, type DragEvent } from 'react';
import { formatBytes } from '@/lib/formatBytes';
import { type UploadItem } from '@/lib/useMediaUploadQueue';

export const MEDIA_ACCEPT = 'image/jpeg,image/png,image/webp,image/svg+xml,application/pdf';

/**
 * Desktop gets drag-and-drop; mobile falls back to the native file picker
 * automatically (there is no drag surface on a touch device to break) — no
 * separate mobile code path needed.
 */
export function MediaDropzone({
    onFiles,
    disabled,
}: {
    onFiles: (files: File[]) => void;
    disabled?: boolean;
}) {
    const [dragging, setDragging] = useState(false);
    const inputRef = useRef<HTMLInputElement>(null);

    function handleDrop(e: DragEvent<HTMLDivElement>) {
        e.preventDefault();
        setDragging(false);
        if (disabled) return;
        const files = Array.from(e.dataTransfer.files ?? []);
        if (files.length) onFiles(files);
    }

    return (
        <div
            onDragOver={(e) => {
                e.preventDefault();
                if (!disabled) setDragging(true);
            }}
            onDragLeave={() => setDragging(false)}
            onDrop={handleDrop}
            className={`flex flex-col items-center justify-center gap-2 rounded-[16px] border-2 border-dashed p-8 text-center transition-colors ${
                dragging ? 'border-accent bg-accent/5' : 'border-divider'
            }`}
        >
            <CloudUpload size={22} className="text-dim" />
            <p className="text-sm text-muted">
                <button
                    type="button"
                    onClick={() => inputRef.current?.click()}
                    disabled={disabled}
                    className="font-medium text-accent hover:underline disabled:opacity-50"
                >
                    Browse files
                </button>{' '}
                or drag them here
            </p>
            <p className="text-xs text-dim">JPEG, PNG, WebP, SVG, PDF</p>
            <input
                ref={inputRef}
                type="file"
                multiple
                accept={MEDIA_ACCEPT}
                className="hidden"
                disabled={disabled}
                onChange={(e) => {
                    const files = Array.from(e.target.files ?? []);
                    if (files.length) onFiles(files);
                    e.target.value = '';
                }}
            />
        </div>
    );
}

export function UploadQueueList({
    items,
    onRetry,
    onCancel,
    onDismiss,
}: {
    items: UploadItem[];
    onRetry: (id: string) => void;
    onCancel: (id: string) => void;
    onDismiss: (id: string) => void;
}) {
    if (items.length === 0) return null;

    const succeeded = items.filter((i) => i.status === 'success').length;
    const failed = items.filter((i) => i.status === 'error').length;
    const active = items.filter((i) => i.status === 'queued' || i.status === 'uploading').length;

    return (
        <div className="mt-4 flex flex-col gap-2">
            {active === 0 && (succeeded > 0 || failed > 0) && (
                <p className="text-sm">
                    {succeeded > 0 && <span className="text-emerald-500">{succeeded} uploaded</span>}
                    {succeeded > 0 && failed > 0 && <span className="text-dim"> · </span>}
                    {failed > 0 && (
                        <span className="text-red-500">
                            {failed} file{failed === 1 ? '' : 's'} need{failed === 1 ? 's' : ''} attention
                        </span>
                    )}
                </p>
            )}
            <div className="flex flex-col gap-1.5">
                {items.map((item) => (
                    <div
                        key={item.id}
                        className="flex items-center gap-3 rounded-[10px] border border-divider px-3 py-2"
                    >
                        <span className="shrink-0">
                            {item.status === 'success' && (
                                <CircleCheck size={16} className="text-emerald-500" />
                            )}
                            {item.status === 'error' && <CircleAlert size={16} className="text-red-500" />}
                            {(item.status === 'uploading' || item.status === 'queued') && (
                                <Loader2 size={16} className="animate-spin text-dim" />
                            )}
                        </span>
                        <div className="min-w-0 flex-1">
                            <p className="truncate text-sm text-ink">{item.file.name}</p>
                            {item.status === 'uploading' && (
                                <div className="mt-1 h-1 w-full overflow-hidden rounded-full bg-divider">
                                    <div
                                        className="h-full rounded-full bg-accent transition-[width]"
                                        style={{ width: `${item.progress}%` }}
                                    />
                                </div>
                            )}
                            {item.status === 'error' && item.error ? (
                                <p className="mt-0.5 truncate text-xs text-red-500">{item.error}</p>
                            ) : (
                                <p className="mt-0.5 text-xs text-dim">
                                    {formatBytes(item.file.size)}
                                    {item.status === 'queued' ? ' · Queued' : ''}
                                </p>
                            )}
                        </div>
                        <div className="flex shrink-0 items-center gap-1">
                            {item.status === 'error' && (
                                <button
                                    type="button"
                                    onClick={() => onRetry(item.id)}
                                    aria-label={`Retry ${item.file.name}`}
                                    className="rounded-full p-1.5 text-dim hover:text-ink"
                                >
                                    <RotateCcw size={14} />
                                </button>
                            )}
                            {(item.status === 'queued' || item.status === 'uploading') && (
                                <button
                                    type="button"
                                    onClick={() => onCancel(item.id)}
                                    aria-label={`Cancel ${item.file.name}`}
                                    className="rounded-full p-1.5 text-dim hover:text-ink"
                                >
                                    <X size={14} />
                                </button>
                            )}
                            {(item.status === 'success' || item.status === 'error') && (
                                <button
                                    type="button"
                                    onClick={() => onDismiss(item.id)}
                                    aria-label={`Dismiss ${item.file.name}`}
                                    className="rounded-full p-1.5 text-dim hover:text-ink"
                                >
                                    <X size={14} />
                                </button>
                            )}
                        </div>
                    </div>
                ))}
            </div>
        </div>
    );
}
