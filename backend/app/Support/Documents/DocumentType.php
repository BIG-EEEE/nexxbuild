<?php

namespace App\Support\Documents;

enum DocumentType: string
{
    case OrderConfirmation = 'order-confirmation';
    case Invoice = 'invoice';
    case Receipt = 'receipt';

    /** The heading on the PDF and the name in the admin. */
    public function title(): string
    {
        return match ($this) {
            self::OrderConfirmation => 'Order confirmation',
            self::Invoice => 'Invoice',
            self::Receipt => 'Receipt',
        };
    }

    public function numberLabel(): string
    {
        return match ($this) {
            self::OrderConfirmation => 'Order number',
            self::Invoice => 'Invoice number',
            self::Receipt => 'Receipt number',
        };
    }

    public function datePrefix(): string
    {
        return match ($this) {
            self::OrderConfirmation => 'ORD',
            self::Invoice => 'INV',
            self::Receipt => 'RCT',
        };
    }

    public function blurb(): string
    {
        return match ($this) {
            self::OrderConfirmation => 'Sent when an order is accepted: what was ordered and what it costs.',
            self::Invoice => 'A request for payment, with a due date and the amount outstanding.',
            self::Receipt => 'Proof of payment: what was paid, when, and how.',
        };
    }
}
