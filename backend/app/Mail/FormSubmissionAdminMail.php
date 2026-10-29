<?php

namespace App\Mail;

use App\Models\FormSubmission;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * The "New Job Application Received" style admin alert (M17 §29) — built
 * from the submission's actual field labels/values rather than an
 * admin-authored template string, since a form's field set is dynamic
 * per-form and there's no fixed token list to templatize against
 * (unlike EmailTemplate's TOKENS system for the fixed order-confirmation
 * shape).
 */
class FormSubmissionAdminMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(public readonly FormSubmission $submission) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: "New submission — {$this->submission->form->name}",
        );
    }

    public function content(): Content
    {
        $fields = $this->submission->form->fields;
        $rows = $fields->map(fn ($field) => [
            'label' => $field->label,
            'value' => $this->formatValue($this->submission->data[$field->name] ?? null, $field->type),
        ])->filter(fn ($row) => $row['value'] !== null)->values();

        return new Content(
            markdown: 'emails.forms.submission-admin',
            with: [
                'formName' => $this->submission->form->name,
                'rows' => $rows,
                'submittedAt' => $this->submission->created_at,
            ],
        );
    }

    private function formatValue(mixed $value, string $type): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        if (is_array($value)) {
            return implode(', ', array_map('strval', $value));
        }

        if (in_array($type, ['file', 'multi_file'], true)) {
            return 'Uploaded — view in the submission detail page.';
        }

        if ($type === 'consent' || $type === 'checkbox') {
            return $value ? 'Yes' : 'No';
        }

        return (string) $value;
    }
}
