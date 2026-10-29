<?php

namespace App\Services\Forms;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;

/**
 * Stores a form-submission file upload the same anti-polyglot way
 * MediaController does (extension derived from the sniffed MIME type,
 * never the client-supplied filename/extension) but on the PRIVATE
 * `local` disk, not `public` — a submission attachment is sensitive
 * business data (M17 §32) with no predictable public URL, unlike a
 * MediaPicker image.
 */
class FormUploadService
{
    private const SAFE_EXTENSIONS = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
        // SVG is only ever surfaced through an <img> tag in the admin UI
        // (browsers sandbox scripts in an <img>-embedded SVG, unlike a
        // direct navigation) — never served as a top-level document.
        'image/svg+xml' => 'svg',
        'application/pdf' => 'pdf',
        'application/msword' => 'doc',
        'application/vnd.openxmlformats-officedocument.wordprocessingml.document' => 'docx',
        'application/vnd.ms-excel' => 'xls',
        'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' => 'xlsx',
        'text/csv' => 'csv',
        'text/plain' => 'csv',
        'video/mp4' => 'mp4',
        'video/quicktime' => 'mov',
        'video/webm' => 'webm',
    ];

    /**
     * @return string the stored, root-relative-to-disk path
     */
    public function store(UploadedFile $file, int $formId, string $subDirectory = ''): string
    {
        $mimeType = $file->getMimeType();
        $extension = self::SAFE_EXTENSIONS[$mimeType] ?? abort(422, 'Unsupported file type.');
        $filename = Str::uuid()->toString().'.'.$extension;
        $directory = $subDirectory === '' ? "form-uploads/{$formId}" : "form-uploads/{$formId}/{$subDirectory}";

        return $file->storeAs($directory, $filename, 'local');
    }
}
