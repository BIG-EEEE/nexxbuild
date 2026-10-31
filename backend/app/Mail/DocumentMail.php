<?php

namespace App\Mail;

use App\Support\Documents\DocumentData;
use App\Support\Documents\DocumentEmail;
use App\Support\Documents\DocumentPdf;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/**
 * An order confirmation, invoice or receipt: the branded email with the same document attached as a PDF.
 * Not queued: the PDF is rendered when the mail is sent, so nothing about it waits on a worker.
 */
class DocumentMail extends Mailable
{
    public function __construct(
        public readonly DocumentData $doc,
        public readonly ?string $style = null,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: DocumentEmail::build($this->doc, $this->style)->subject());
    }

    public function content(): Content
    {
        $mail = DocumentEmail::build($this->doc, $this->style);

        return new Content(view: $mail->htmlView(), text: 'mail.branded-text', with: $mail->payload());
    }

    /** @return list<Attachment> */
    public function attachments(): array
    {
        return [
            Attachment::fromData(fn () => (new DocumentPdf)->output($this->doc, $this->style), $this->doc->filename())
                ->withMime('application/pdf'),
        ];
    }
}
