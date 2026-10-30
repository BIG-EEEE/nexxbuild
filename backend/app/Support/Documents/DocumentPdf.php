<?php

namespace App\Support\Documents;

use App\Support\Brand;
use Barryvdh\DomPDF\Facade\Pdf;
use Barryvdh\DomPDF\PDF as DomPdf;
use Illuminate\Support\Facades\File;

/**
 * Turns a DocumentData into an A4 PDF (order confirmation, invoice or receipt) in one of the two looks. Generated on
 * demand and streamed or attached; nothing is written to a public folder.
 */
final class DocumentPdf
{
    /** @return array<string, mixed> */
    public function data(DocumentData $doc): array
    {
        return [
            'doc' => $doc,
            'brand' => Brand::company(),
            'logo' => Brand::logoDataUri(),
            'palette' => Brand::palette(),
            'fontDir' => str_replace('\\', '/', resource_path('views/pdf/fonts')),
        ];
    }

    public function make(DocumentData $doc, ?string $style = null): DomPdf
    {
        $style = in_array($style, Brand::STYLES, true) ? $style : Brand::style();
        // dompdf caches the embedded fonts here the first time a PDF is made.
        File::ensureDirectoryExists(storage_path('fonts'));
        // dompdf resolves relative paths from a "public" folder and throws when it is missing. The templates use an
        // inline logo and an absolute font path, so any folder that always exists will do.
        config(['dompdf.public_path' => resource_path('views/pdf')]);

        return Pdf::setOption([
            'isRemoteEnabled' => false,
            'isPhpEnabled' => false,
            'defaultFont' => 'DejaVu Sans',
            'dpi' => 96,
        ])->loadView('pdf.document-'.$style, $this->data($doc))->setPaper('a4');
    }

    /** The PDF bytes, for an email attachment. */
    public function output(DocumentData $doc, ?string $style = null): string
    {
        return $this->make($doc, $style)->output();
    }
}
