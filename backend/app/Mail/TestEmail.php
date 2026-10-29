<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/**
 * Sent by the "Send test email" action on the M12 email-configuration
 * page — proves the current settings actually work before a Super Admin
 * trusts them for real customer email.
 */
class TestEmail extends Mailable
{
    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Test email from '.config('app.name'));
    }

    public function content(): Content
    {
        return new Content(markdown: 'emails.test');
    }
}
