<?php

namespace App\Mail;

use App\Models\Form;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * The optional "Thank you for applying" confirmation sent back to the
 * person who submitted the form (M17 §29) — subject/message are plain,
 * admin-configured strings with no token-interpolation surface (a form's
 * confirmation text is short and fixed by design, not a templating
 * system).
 */
class FormSubmissionConfirmationMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(public readonly Form $form) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: $this->form->confirmation_subject ?: 'Thanks — we received your submission.',
        );
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'emails.forms.submission-confirmation',
            with: [
                'message' => $this->form->confirmation_message ?: 'Thank you — we\'ve received your submission and will be in touch soon.',
            ],
        );
    }
}
