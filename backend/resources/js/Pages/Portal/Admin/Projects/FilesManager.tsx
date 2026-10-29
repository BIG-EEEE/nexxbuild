import { router, useForm } from '@inertiajs/react';
import { Download, Trash2, Upload } from 'lucide-react';
import { type FormEvent, useRef } from 'react';
import { Button } from '@/components/ui/button';
import { formatBytes } from '@/lib/formatBytes';
import { type FileCategory, type ProjectFileItem } from '@/types/models';

const inputClasses =
    'input-inset h-auto w-full rounded-[12px] border border-divider bg-canvas px-3.5 py-2.5 text-sm text-ink placeholder:text-dim transition-colors focus-visible:border-accent';

const CATEGORIES: { value: FileCategory; label: string }[] = [
    { value: 'brand_assets', label: 'Brand Assets' },
    { value: 'content', label: 'Content' },
    { value: 'design', label: 'Design' },
    { value: 'documents', label: 'Documents' },
    { value: 'deliverables', label: 'Deliverables' },
    { value: 'other', label: 'Other' },
];

export function FilesManager({
    projectSlug,
    files,
    canDelete = true,
}: {
    projectSlug: string;
    files: ProjectFileItem[];
    canDelete?: boolean;
}) {
    const fileInputRef = useRef<HTMLInputElement>(null);
    const { data, setData, post, processing, errors, reset } = useForm<{
        file: File | null;
        category: FileCategory;
        client_visible: boolean;
    }>({
        file: null,
        category: 'documents',
        client_visible: true,
    });

    function submit(e: FormEvent) {
        e.preventDefault();
        post(`/portal/admin/website/projects/${projectSlug}/files`, {
            preserveScroll: true,
            forceFormData: true,
            onSuccess: () => {
                reset();
                if (fileInputRef.current) fileInputRef.current.value = '';
            },
        });
    }

    function destroy(file: ProjectFileItem) {
        if (!confirm(`Delete "${file.original_filename}"?`)) return;
        router.delete(`/portal/admin/website/projects/${projectSlug}/files/${file.id}`, {
            preserveScroll: true,
        });
    }

    return (
        <div className="flex flex-col gap-4">
            <div className="neu divide-y divide-divider rounded-[16px]">
                {files.length === 0 && <p className="p-5 text-sm text-muted">No files yet.</p>}
                {files.map((file) => (
                    <div key={file.id} className="flex items-center justify-between gap-4 p-5">
                        <div className="min-w-0">
                            <p className="truncate font-medium text-ink">{file.original_filename}</p>
                            <p className="mt-0.5 text-sm text-dim">
                                {CATEGORIES.find((c) => c.value === file.category)?.label} ·{' '}
                                {formatBytes(file.size)} · {file.uploader?.name ?? 'Unknown'}
                                {!file.client_visible && ' · Hidden from client'}
                            </p>
                        </div>
                        <div className="flex shrink-0 items-center gap-1">
                            <a
                                href={`/portal/files/${file.id}/download`}
                                className="flex h-8 w-8 items-center justify-center rounded-full text-dim hover:bg-canvas hover:text-ink"
                                aria-label={`Download ${file.original_filename}`}
                            >
                                <Download size={15} />
                            </a>
                            {canDelete && (
                                <button
                                    type="button"
                                    onClick={() => destroy(file)}
                                    className="flex h-8 w-8 items-center justify-center rounded-full text-dim hover:bg-canvas hover:text-red-500"
                                    aria-label={`Delete ${file.original_filename}`}
                                >
                                    <Trash2 size={15} />
                                </button>
                            )}
                        </div>
                    </div>
                ))}
            </div>

            <form onSubmit={submit} className="neu flex flex-col gap-4 rounded-[16px] p-6">
                <div>
                    <label className="mb-1.5 block text-sm font-medium text-ink">File</label>
                    <input
                        ref={fileInputRef}
                        type="file"
                        className={inputClasses}
                        onChange={(e) => setData('file', e.target.files?.[0] ?? null)}
                    />
                    {errors.file && <p className="mt-1.5 text-xs text-red-500">{errors.file}</p>}
                </div>
                <div className="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label className="mb-1.5 block text-sm font-medium text-ink">Category</label>
                        <select
                            className={inputClasses}
                            value={data.category}
                            onChange={(e) => setData('category', e.target.value as FileCategory)}
                        >
                            {CATEGORIES.map((c) => (
                                <option key={c.value} value={c.value}>
                                    {c.label}
                                </option>
                            ))}
                        </select>
                    </div>
                    <label className="flex items-end gap-2 pb-2.5 text-sm text-ink">
                        <input
                            type="checkbox"
                            checked={data.client_visible}
                            onChange={(e) => setData('client_visible', e.target.checked)}
                        />
                        Visible to client
                    </label>
                </div>
                <div className="flex justify-end">
                    <Button type="submit" disabled={processing || !data.file}>
                        <Upload size={15} />
                        Upload
                    </Button>
                </div>
            </form>
        </div>
    );
}
