import { CloudUpload, File as FileIcon, X } from 'lucide-react';
import { useEffect, useMemo, useRef, useState, type DragEvent } from 'react';
import { formatBytes } from '@/lib/formatBytes';

/**
 * A multi-file staging dropzone for a public form's file/multi_file
 * fields — nothing is uploaded until the whole form submits, so this
 * only ever manages an in-memory File[] and its previews. Same visual
 * language as MediaUploadQueue's MediaDropzone (dashed border, accent
 * hover state, CloudUpload icon) so it reads as the same app.
 *
 * Every row uses `min-w-0` + `truncate` and a fixed-size thumbnail box —
 * a long filename or a large image must never widen the row past its
 * container (this renders on phones as often as desktops).
 */
export function FormFileDropzone({
    files,
    onChange,
    multiple,
    accept,
    disabled,
}: {
    files: File[];
    onChange: (files: File[]) => void;
    multiple: boolean;
    accept?: string;
    disabled?: boolean;
}) {
    const [dragging, setDragging] = useState(false);
    const inputRef = useRef<HTMLInputElement>(null);

    function addFiles(incoming: File[]) {
        if (incoming.length === 0) return;
        onChange(multiple ? [...files, ...incoming] : [incoming[0]]);
    }

    function removeAt(index: number) {
        onChange(files.filter((_, i) => i !== index));
    }

    return (
        <div className="flex flex-col gap-3">
            <div
                onDragOver={(e: DragEvent<HTMLDivElement>) => {
                    e.preventDefault();
                    if (!disabled) setDragging(true);
                }}
                onDragLeave={() => setDragging(false)}
                onDrop={(e: DragEvent<HTMLDivElement>) => {
                    e.preventDefault();
                    setDragging(false);
                    if (disabled) return;
                    addFiles(Array.from(e.dataTransfer.files ?? []));
                }}
                className={`flex flex-col items-center justify-center gap-2 rounded-[16px] border-2 border-dashed p-6 text-center transition-colors ${
                    dragging ? 'border-accent bg-accent/5' : 'border-divider'
                }`}
            >
                <CloudUpload size={20} className="text-dim" />
                <p className="text-sm text-muted">
                    <button
                        type="button"
                        onClick={() => inputRef.current?.click()}
                        disabled={disabled}
                        className="font-medium text-accent hover:underline disabled:opacity-50"
                    >
                        Browse {multiple ? 'files' : 'a file'}
                    </button>{' '}
                    or drag {multiple ? 'them' : 'it'} here
                </p>
                <input
                    ref={inputRef}
                    type="file"
                    multiple={multiple}
                    accept={accept}
                    className="hidden"
                    disabled={disabled}
                    onChange={(e) => {
                        addFiles(Array.from(e.target.files ?? []));
                        e.target.value = '';
                    }}
                />
            </div>

            {files.length > 0 && (
                <div className="flex flex-col gap-1.5">
                    {files.map((file, i) => (
                        <FileRow key={`${file.name}-${file.size}-${i}`} file={file} onRemove={() => removeAt(i)} />
                    ))}
                </div>
            )}
        </div>
    );
}

function FileRow({ file, onRemove }: { file: File; onRemove: () => void }) {
    // The object URL is derived straight from `file`, not stored state —
    // computing it during render (memoized) avoids a setState-in-effect
    // render cascade; the effect below only ever runs for its cleanup.
    const previewUrl = useMemo(() => (file.type.startsWith('image/') ? URL.createObjectURL(file) : null), [file]);

    useEffect(() => {
        return () => {
            if (previewUrl) URL.revokeObjectURL(previewUrl);
        };
    }, [previewUrl]);

    return (
        <div className="flex min-w-0 items-center gap-3 rounded-[10px] border border-divider px-3 py-2">
            <div className="flex h-10 w-10 shrink-0 items-center justify-center overflow-hidden rounded-[8px] bg-canvas">
                {previewUrl ? (
                    <img src={previewUrl} alt="" className="h-full w-full object-cover" />
                ) : (
                    <FileIcon size={16} className="text-dim" />
                )}
            </div>
            <div className="min-w-0 flex-1">
                <p className="truncate text-sm text-ink">{file.name}</p>
                <p className="mt-0.5 text-xs text-dim">{formatBytes(file.size)}</p>
            </div>
            <button
                type="button"
                onClick={onRemove}
                aria-label={`Remove ${file.name}`}
                className="flex h-8 w-8 shrink-0 items-center justify-center rounded-full text-dim hover:bg-canvas hover:text-red-500"
            >
                <X size={14} />
            </button>
        </div>
    );
}
