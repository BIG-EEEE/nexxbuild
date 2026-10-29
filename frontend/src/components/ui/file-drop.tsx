"use client";

import { X } from "lucide-react";
import { useId, useRef, useState, type DragEvent } from "react";
import { Icon3d } from "@/components/content/icon-3d";
import { cn } from "@/lib/utils/cn";

export const FILE_LIMITS = {
  maxFiles: 5,
  maxBytes: 10 * 1024 * 1024,
  extensions: [
    ".pdf",
    ".doc",
    ".docx",
    ".ppt",
    ".pptx",
    ".xls",
    ".xlsx",
    ".png",
    ".jpg",
    ".jpeg",
    ".webp",
    ".zip",
    ".txt",
  ],
} as const;

export function formatBytes(bytes: number) {
  if (bytes < 1024) return `${bytes} B`;
  if (bytes < 1024 * 1024) return `${Math.round(bytes / 1024)} KB`;
  return `${(bytes / (1024 * 1024)).toFixed(1)} MB`;
}

/** Why a file is refused, or null when it is acceptable. Pure, so it is unit-tested directly. */
export function rejectReason(file: { name: string; size: number }): string | null {
  const ext = file.name.slice(file.name.lastIndexOf(".")).toLowerCase();
  if (!(FILE_LIMITS.extensions as readonly string[]).includes(ext))
    return `${file.name}: this file type is not accepted.`;
  if (file.size > FILE_LIMITS.maxBytes)
    return `${file.name}: larger than ${formatBytes(FILE_LIMITS.maxBytes)}.`;
  if (file.size === 0) return `${file.name}: the file is empty.`;
  return null;
}

/**
 * Optional file attachment with drag and drop. A real, visually hidden `<input type="file">` covers
 * the drop area, so click, keyboard (Tab then Enter or Space) and screen readers use the native
 * control; dropping works natively and the area highlights while dragging. Chosen files are listed
 * with a remove button each, limits are stated beside the field, and refused files are explained in
 * words. Files are only held in the form: sending is switched off until M6.
 */
export function FileDrop({ name = "attachments" }: { name?: string }) {
  const uid = useId();
  const labelId = `${uid}-label`;
  const helpId = `${uid}-help`;
  const inputRef = useRef<HTMLInputElement>(null);
  const [files, setFiles] = useState<File[]>([]);
  const [problems, setProblems] = useState<string[]>([]);
  const [dragging, setDragging] = useState(false);
  const [announcement, setAnnouncement] = useState("");

  function sync(next: File[]) {
    setFiles(next);
    const input = inputRef.current;
    if (input && typeof DataTransfer !== "undefined") {
      const dt = new DataTransfer();
      next.forEach((f) => dt.items.add(f));
      input.files = dt.files;
    }
  }

  function addFiles(incoming: File[]) {
    const issues: string[] = [];
    const merged = [...files];
    for (const file of incoming) {
      const reason = rejectReason(file);
      if (reason) issues.push(reason);
      else if (merged.some((f) => f.name === file.name && f.size === file.size)) continue;
      else if (merged.length >= FILE_LIMITS.maxFiles)
        issues.push(`${file.name}: no more than ${FILE_LIMITS.maxFiles} files.`);
      else merged.push(file);
    }
    sync(merged);
    setProblems(issues);
    setAnnouncement(
      `${merged.length} ${merged.length === 1 ? "file" : "files"} attached.${
        issues.length ? ` ${issues.length} not accepted.` : ""
      }`,
    );
  }

  function remove(index: number) {
    const removed = files[index];
    sync(files.filter((_, i) => i !== index));
    setProblems([]);
    setAnnouncement(removed ? `${removed.name} removed.` : "File removed.");
  }

  function onDrop(event: DragEvent<HTMLDivElement>) {
    // The overlaid input receives the native drop; this only resets the highlight.
    setDragging(false);
    if (event.target !== inputRef.current && event.dataTransfer.files.length) {
      event.preventDefault();
      addFiles([...event.dataTransfer.files]);
    }
  }

  return (
    <div className="flex flex-col gap-2">
      <span id={labelId} className="text-small font-medium text-foreground">
        Attach a file <span className="text-muted-foreground">(optional)</span>
      </span>
      <div
        onDragEnter={() => setDragging(true)}
        onDragLeave={() => setDragging(false)}
        onDragOver={(e) => e.preventDefault()}
        onDrop={onDrop}
        className={cn(
          "relative rounded-[14px] border-2 border-dashed border-border bg-background px-4 py-3 transition-colors hover:border-muted-foreground has-[input:focus-visible]:outline-2 has-[input:focus-visible]:outline-offset-3 has-[input:focus-visible]:outline-ring",
          dragging && "border-ring bg-muted",
        )}
      >
        <input
          ref={inputRef}
          type="file"
          name={name}
          multiple
          accept={FILE_LIMITS.extensions.join(",")}
          aria-labelledby={labelId}
          aria-describedby={helpId}
          onChange={(e) => {
            addFiles([...(e.target.files ?? [])]);
          }}
          className="absolute inset-0 size-full cursor-pointer opacity-0"
        />
        <div className="pointer-events-none flex items-center gap-3 text-left">
          <Icon3d name="folder" size={40} className="shrink-0" />
          <div className="min-w-0">
            <p className="text-small font-medium">
              Drop files here, or <span className="underline underline-offset-4">browse</span>
            </p>
            <p id={helpId} className="text-label text-muted-foreground">
            PDF, Word, Excel, PowerPoint, images, ZIP or text. Up to {FILE_LIMITS.maxFiles} files,{" "}
              {formatBytes(FILE_LIMITS.maxBytes)} each.
            </p>
          </div>
        </div>
      </div>

      {problems.length > 0 && (
        <ul role="alert" className="m-0 flex list-none flex-col gap-1 p-0 text-label font-medium">
          {problems.map((p) => (
            <li key={p}>Error: {p}</li>
          ))}
        </ul>
      )}

      {files.length > 0 && (
        <ul className="m-0 flex list-none flex-col gap-2 p-0" aria-label="Attached files">
          {files.map((file, i) => (
            <li
              key={`${file.name}-${file.size}`}
              className="flex items-center justify-between gap-3 rounded-[10px] border border-border bg-background py-2 pr-2 pl-4 text-small"
            >
              <span className="min-w-0 truncate">
                {file.name}{" "}
                <span className="text-muted-foreground">({formatBytes(file.size)})</span>
              </span>
              <button
                type="button"
                onClick={() => remove(i)}
                aria-label={`Remove ${file.name}`}
                className="nx-control grid size-9 shrink-0 place-items-center rounded-full text-muted-foreground transition-colors hover:bg-muted hover:text-foreground"
              >
                <X className="size-4" aria-hidden="true" />
              </button>
            </li>
          ))}
        </ul>
      )}
      <p aria-live="polite" className="sr-only">
        {announcement}
      </p>
    </div>
  );
}
