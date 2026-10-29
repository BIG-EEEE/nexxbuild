<?php

namespace App\Mail;

use App\Models\EmailTemplate;
use App\Models\Order;
use App\Services\Communications\TemplateRenderer;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\URL;

/**
 * The purchase-confirmation receipt (M11 follow-up, M12 §7 template
 * support) — sent once from SendOrderConfirmationEmail when OrderPaid
 * fires. Goes to `customer_email` directly rather than a Notification,
 * since a guest checkout has no User/Notifiable to attach one to.
 * Subject/intro/button label/footer come from the `order_confirmation`
 * EmailTemplate when a Super Admin has customized and activated one;
 * otherwise the Mailable's own defaults render exactly as before —
 * customization is additive, never a hard dependency.
 */
class OrderConfirmationMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(public readonly Order $order) {}

    public function envelope(): Envelope
    {
        $template = EmailTemplate::forKey('order_confirmation');

        return new Envelope(
            subject: $template ? $this->renderTokens($template->subject) : "Order confirmed — {$this->order->order_number}",
        );
    }

    public function content(): Content
    {
        $template = EmailTemplate::forKey('order_confirmation');

        return new Content(
            markdown: 'emails.orders.confirmation',
            with: [
                'order' => $this->order,
                'receiptUrl' => URL::signedRoute(
                    'receipt.show',
                    ['order' => $this->order->order_number],
                    now()->addDays(30),
                ),
                'intro' => $template ? $this->renderTokens($template->intro) : null,
                'buttonLabel' => $template?->button_label ? $this->renderTokens($template->button_label) : null,
                'footer' => $template?->footer ? $this->renderTokens($template->footer) : null,
            ],
        );
    }

    private function renderTokens(string $text): string
    {
        return TemplateRenderer::render($text, [
            'customer_name' => $this->order->customer_name,
            'order_number' => $this->order->order_number,
            'order_total' => "{$this->order->currency} {$this->order->total}",
            'site_name' => config('app.name'),
        ]);
    }
}
