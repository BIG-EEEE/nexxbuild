import { useRef, useState } from 'react';
import { formatBytes } from '@/lib/formatBytes';
import { type MediaItem } from '@/types/models';

export type UploadItemStatus = 'queued' | 'uploading' | 'success' | 'error';

export type UploadItem = {
    id: string;
    file: File;
    status: UploadItemStatus;
    progress: number;
    error: string | null;
    result: MediaItem | null;
};

function getCsrfToken(): string {
    return document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') ?? '';
}

function makeId(): string {
    return typeof crypto !== 'undefined' && 'randomUUID' in crypto
        ? crypto.randomUUID()
        : `${Date.now()}-${Math.random().toString(36).slice(2)}`;
}

function parseErrorMessage(xhr: XMLHttpRequest): string {
    try {
        const body = JSON.parse(xhr.responseText) as { message?: string; errors?: { file?: string[] } };
        if (body?.errors?.file?.[0]) return body.errors.file[0];
        if (body?.message) return body.message;
    } catch {
        // Response wasn't JSON — fall through to a status-based message.
    }

    if (xhr.status === 413) return 'The server rejected this upload as too large.';
    if (xhr.status === 422) return 'This file was rejected by validation.';
    if (xhr.status === 403) return 'You are not authorized to upload media.';
    if (xhr.status === 0) return 'Upload timed out or the connection was lost.';

    return `Upload failed (server returned ${xhr.status}).`;
}

/**
 * Real multi-file upload engine: XHR (not fetch) for genuine byte-level
 * progress events, a concurrency limit so a large batch never opens more
 * simultaneous connections than a shared-hosting PHP-FPM pool can
 * comfortably serve, and per-file retry/cancel so one failure never loses
 * the rest of a batch.
 *
 * The live queue lives in a ref, mutated in place by plain (hoisted)
 * functions — not new closures created on every render — and mirrored into
 * React state only for rendering, via `sync()`. A naive setState-per-item
 * version has a real race: multiple uploads finishing in the same tick
 * would each capture a stale `items` array in their closure and clobber
 * each other's status updates.
 */
export function useMediaUploadQueue(options: {
    url: string;
    maxUploadBytes: number | null;
    concurrency?: number;
    onSuccess?: (item: MediaItem) => void;
}) {
    const { url, maxUploadBytes, concurrency = 3, onSuccess } = options;
    const queueRef = useRef<UploadItem[]>([]);
    const xhrRefs = useRef(new Map<string, XMLHttpRequest>());
    const activeCount = useRef(0);
    const [items, setItems] = useState<UploadItem[]>([]);

    function sync() {
        setItems([...queueRef.current]);
    }

    function pump() {
        while (activeCount.current < concurrency) {
            const next = queueRef.current.find((i) => i.status === 'queued');
            if (!next) break;
            startUpload(next);
        }
    }

    function startUpload(item: UploadItem) {
        activeCount.current += 1;
        item.status = 'uploading';
        item.progress = 0;
        item.error = null;
        sync();

        const xhr = new XMLHttpRequest();
        xhrRefs.current.set(item.id, xhr);
        const formData = new FormData();
        formData.append('file', item.file);

        xhr.upload.addEventListener('progress', (e) => {
            if (!e.lengthComputable) return;
            item.progress = Math.round((e.loaded / e.total) * 100);
            sync();
        });

        const finish = () => {
            xhrRefs.current.delete(item.id);
            activeCount.current -= 1;
            sync();
            pump();
        };

        xhr.addEventListener('load', () => {
            if (xhr.status >= 200 && xhr.status < 300) {
                let result: MediaItem | null = null;
                try {
                    result = JSON.parse(xhr.responseText) as MediaItem;
                } catch {
                    // Unexpected non-JSON 2xx — treat as success with no data.
                }
                item.status = 'success';
                item.progress = 100;
                item.result = result;
                if (result) onSuccess?.(result);
            } else {
                item.status = 'error';
                item.error = parseErrorMessage(xhr);
            }
            finish();
        });

        xhr.addEventListener('error', () => {
            item.status = 'error';
            item.error = 'Network error — check your connection and retry.';
            finish();
        });

        xhr.addEventListener('abort', () => {
            item.status = 'error';
            item.error = 'Cancelled.';
            finish();
        });

        xhr.open('POST', url);
        xhr.setRequestHeader('X-CSRF-TOKEN', getCsrfToken());
        xhr.setRequestHeader('Accept', 'application/json');
        xhr.send(formData);
    }

    function addFiles(files: File[]) {
        const newItems: UploadItem[] = files.map((file) => {
            const oversized = maxUploadBytes !== null && file.size > maxUploadBytes;

            return {
                id: makeId(),
                file,
                status: oversized ? 'error' : 'queued',
                progress: 0,
                error: oversized
                    ? `File is ${formatBytes(file.size)}, but this server currently accepts files up to ${formatBytes(maxUploadBytes ?? 0)}.`
                    : null,
                result: null,
            };
        });
        queueRef.current = [...queueRef.current, ...newItems];
        sync();
        pump();
    }

    function retry(id: string) {
        const item = queueRef.current.find((i) => i.id === id);
        if (!item) return;
        item.status = 'queued';
        item.error = null;
        item.progress = 0;
        sync();
        pump();
    }

    function cancel(id: string) {
        const xhr = xhrRefs.current.get(id);
        if (xhr) {
            xhr.abort();
            return;
        }
        queueRef.current = queueRef.current.filter((i) => i.id !== id);
        sync();
    }

    function dismiss(id: string) {
        queueRef.current = queueRef.current.filter((i) => i.id !== id);
        sync();
    }

    function clearFinished() {
        queueRef.current = queueRef.current.filter((i) => i.status !== 'success');
        sync();
    }

    return { items, addFiles, retry, cancel, dismiss, clearFinished };
}
