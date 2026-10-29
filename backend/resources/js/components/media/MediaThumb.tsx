import { Check, FileText, ImageOff } from 'lucide-react';
import { useState } from 'react';
import { formatBytes } from '@/lib/formatBytes';
import { type MediaItem } from '@/types/models';

/**
 * The one thumbnail-card presentation shared by the full Media Library
 * page and the MediaPicker modal — so the two never visually drift apart.
 */
export function MediaThumb({
    item,
    selected = false,
    onClick,
    footer,
}: {
    item: MediaItem;
    selected?: boolean;
    onClick?: () => void;
    footer?: React.ReactNode;
}) {
    const isSvg = item.mime_type === 'image/svg+xml';
    const isPdf = item.mime_type === 'application/pdf';
    const [failed, setFailed] = useState(false);
    // Grid tiles never need full resolution — fall back to the original
    // only when no derivative exists yet (large-dimension source still
    // queued, or processing was skipped as unsafe).
    const displaySrc = item.thumbnail_path ?? item.path;

    return (
        <button
            type="button"
            onClick={onClick}
            className={`group relative flex w-full flex-col overflow-hidden rounded-[14px] border text-left transition-colors ${
                selected ? 'border-accent' : 'border-divider hover:border-dim'
            }`}
        >
            <div className="relative aspect-square w-full overflow-hidden bg-canvas">
                {item.path && !failed && !isPdf ? (
                    <img
                        src={displaySrc}
                        alt={item.alt_text ?? ''}
                        loading="lazy"
                        width={item.width ?? undefined}
                        height={item.height ?? undefined}
                        onError={() => setFailed(true)}
                        className={`h-full w-full ${isSvg ? 'object-contain p-6' : 'object-cover'}`}
                    />
                ) : (
                    <span className="flex h-full w-full items-center justify-center text-dim">
                        {isPdf ? <FileText size={20} /> : <ImageOff size={20} />}
                    </span>
                )}
                {selected && (
                    <span className="absolute right-2 top-2 flex h-6 w-6 items-center justify-center rounded-full bg-accent text-accent-ink">
                        <Check size={13} />
                    </span>
                )}
                {item.in_use && (
                    <span className="absolute bottom-2 left-2 rounded-full bg-canvas/90 px-2 py-0.5 text-[10px] font-medium text-muted backdrop-blur-sm">
                        In use
                    </span>
                )}
            </div>
            <div className="p-2.5">
                <p className="truncate text-xs font-medium text-ink">{item.original_filename}</p>
                <p className="mt-0.5 text-[11px] text-dim">
                    {formatBytes(item.size)}
                    {item.width && item.height ? ` · ${item.width}×${item.height}` : ''}
                </p>
            </div>
            {footer}
        </button>
    );
}
