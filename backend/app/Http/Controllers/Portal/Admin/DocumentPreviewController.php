<?php

namespace App\Http\Controllers\Portal\Admin;

use App\Http\Controllers\Controller;
use App\Mail\DocumentMail;
use App\Models\EmailSetting;
use App\Services\Communications\EmailLogger;
use App\Support\Brand;
use App\Support\Documents\DocumentEmail;
use App\Support\Documents\DocumentPdf;
use App\Support\Documents\DocumentType;
use App\Support\Documents\SampleDocuments;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Mail;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;
use Throwable;

/**
 * Preview of the three branded documents (order confirmation, invoice, receipt) as an email and as a PDF, built from
 * sample data only. Nothing here reads or writes real orders; the only side effect is the "Send test" action, which
 * mails the sample to the signed-in user's own address.
 */
class DocumentPreviewController extends Controller
{
    public function index(Request $request): InertiaResponse
    {
        $this->authorizeAccess($request);

        return Inertia::render('Portal/Admin/Communications/Documents', [
            'documents' => collect(DocumentType::cases())->map(fn (DocumentType $t) => [
                'slug' => $t->value,
                'title' => $t->title(),
                'blurb' => $t->blurb(),
            ])->all(),
            'styles' => Brand::STYLES,
            'defaultStyle' => Brand::style(),
            'sendTo' => $request->user()->email,
        ]);
    }

    public function email(Request $request, string $type): Response
    {
        $this->authorizeAccess($request);
        $doc = SampleDocuments::make($this->type($type));

        return response(DocumentEmail::build($doc, $this->style($request))->html(), 200, [
            'Content-Type' => 'text/html; charset=UTF-8',
            // The preview is an admin tool: keep it out of search and out of frames on other sites.
            'X-Robots-Tag' => 'noindex',
        ]);
    }

    public function pdf(Request $request, string $type): Response
    {
        $this->authorizeAccess($request);
        $doc = SampleDocuments::make($this->type($type));

        return (new DocumentPdf)->make($doc, $this->style($request))->stream($doc->filename());
    }

    public function test(Request $request, string $type, EmailLogger $logger): RedirectResponse
    {
        $this->authorizeAccess($request);
        $doc = SampleDocuments::make($this->type($type));
        $to = (string) $request->user()->email;

        // Mirrors the email settings test: with sending switched off the mailer only writes to a log, which would
        // report success for a message nobody receives.
        $settings = EmailSetting::current();
        if (! $settings->enabled || ! $settings->isConfigured()) {
            return back()->with('error', 'Email sending is not enabled yet. Turn it on in Email settings first.');
        }

        $mail = new DocumentMail($doc, $this->style($request));
        $subject = DocumentEmail::build($doc, $this->style($request))->subject();

        try {
            Mail::to($to)->send($mail);
            $logger->logSent(templateKey: 'document_'.$doc->type->value.'_sample', recipientEmail: $to, subject: $subject);

            return back()->with('success', "Sample {$doc->type->title()} sent to {$to}.");
        } catch (Throwable $e) {
            $logger->logFailed(templateKey: 'document_'.$doc->type->value.'_sample', recipientEmail: $to, subject: $subject, errorMessage: $e->getMessage());

            return back()->with('error', 'The sample could not be sent: '.$e->getMessage());
        }
    }

    private function authorizeAccess(Request $request): void
    {
        abort_unless($request->user()->can('manage-communications'), 403);
    }

    private function type(string $slug): DocumentType
    {
        return DocumentType::tryFrom($slug) ?? abort(404);
    }

    private function style(Request $request): ?string
    {
        $style = $request->query('style');

        return is_string($style) && in_array($style, Brand::STYLES, true) ? $style : null;
    }
}
