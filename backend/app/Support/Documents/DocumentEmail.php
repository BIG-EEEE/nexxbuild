<?php

namespace App\Support\Documents;

use App\Mail\BrandedMail;

/** The words of the email that carries each document. The PDF repeats the full detail; the email stays short. */
final class DocumentEmail
{
    public static function build(DocumentData $doc, ?string $style = null): BrandedMail
    {
        $name = $doc->client['Name'] ?? null;
        $title = $doc->type->title();
        $subject = ($doc->sample ? '[Sample] ' : '').match ($doc->type) {
            DocumentType::OrderConfirmation => "Your order is confirmed: {$doc->number}",
            DocumentType::Invoice => "Invoice {$doc->number} from NexxBuild",
            DocumentType::Receipt => "Receipt {$doc->number}: payment received",
        };

        $mail = BrandedMail::make($subject)
            ->style($style)
            ->preheader(match ($doc->type) {
                DocumentType::OrderConfirmation => 'Thank you. Your order is confirmed and the details are attached.',
                DocumentType::Invoice => 'Your invoice is attached. The amount due is '.$doc->money($doc->balanceDue()).'.',
                DocumentType::Receipt => 'We have received your payment. Your receipt is attached.',
            })
            ->greeting(filled($name) ? "Hello {$name}," : 'Hello,');

        if ($doc->sample) {
            $mail->note('This is a sample document made from placeholder details. It does not describe a real order or payment.');
        }

        $mail->line(match ($doc->type) {
            DocumentType::OrderConfirmation => 'Thank you for your order. We have confirmed it, and the details are below and in the attached PDF.',
            DocumentType::Invoice => 'Your invoice is below and in the attached PDF.'.($doc->dueOn ? ' Payment is due by '.$doc->dueOn->format('j F Y').'.' : ''),
            DocumentType::Receipt => 'Thank you. We have received your payment. Your receipt is below and in the attached PDF.',
        })
            ->reference($doc->type->numberLabel(), $doc->number);

        $rows = [];
        foreach ($doc->lines as $line) {
            $label = $line['quantity'] > 1 ? "{$line['description']} × {$line['quantity']}" : $line['description'];
            $rows[$label] = $doc->money($line['quantity'] * $line['unit']);
        }
        $mail->details('Items', $rows);

        $totals = ['Subtotal' => $doc->money($doc->subtotal())];
        if ($doc->discount > 0) {
            $totals['Discount'] = '-'.$doc->money($doc->discount);
        }
        if ($doc->taxRate > 0) {
            $totals[$doc->taxLabel] = $doc->money($doc->tax());
        }
        $totals['Total'] = $doc->money($doc->total());
        if ($doc->type === DocumentType::Invoice) {
            $totals['Amount due'] = $doc->money($doc->balanceDue());
        }
        $mail->details($title === 'Receipt' ? 'Amount paid' : 'Totals', $totals);

        $mail->details($doc->type === DocumentType::Receipt ? 'Payment' : 'How to pay', $doc->paymentFacts());

        if (filled($doc->notes)) {
            $mail->note((string) $doc->notes);
        }

        return $mail->note('Questions? Reply to this email and we will help.');
    }
}
