<?php

namespace App\Listeners;

use App\Events\OrderPaid;
use App\Mail\OrderConfirmationMail;
use App\Services\Communications\EmailLogger;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

class SendOrderConfirmationEmail implements ShouldQueue
{
    public function __construct(private readonly EmailLogger $logger) {}

    public function handle(OrderPaid $event): void
    {
        $order = $event->order->load('items');
        $subject = "Order confirmed — {$order->order_number}";

        try {
            Mail::to($order->customer_email)->send(new OrderConfirmationMail($order));

            $this->logger->logSent(
                templateKey: 'order_confirmation',
                recipientEmail: $order->customer_email,
                subject: $subject,
                recipientName: $order->customer_name,
                client: $order->client,
                related: $order,
            );
        } catch (Throwable $e) {
            Log::warning('Order confirmation email failed to send.', ['order' => $order->order_number, 'message' => $e->getMessage()]);

            $this->logger->logFailed(
                templateKey: 'order_confirmation',
                recipientEmail: $order->customer_email,
                subject: $subject,
                errorMessage: $e->getMessage(),
                recipientName: $order->customer_name,
                client: $order->client,
                related: $order,
            );
        }
    }
}
