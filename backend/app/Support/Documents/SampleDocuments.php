<?php

namespace App\Support\Documents;

/**
 * Made-up documents for the admin preview. Every name, number and amount here is a placeholder, and each document
 * says SAMPLE where a reader would see it, so none can be mistaken for a real record.
 */
final class SampleDocuments
{
    public static function make(DocumentType $type): DocumentData
    {
        $issued = now()->toImmutable()->startOfDay();

        $lines = [
            ['description' => 'Website design and build', 'detail' => 'Sample line item', 'quantity' => 1, 'unit' => 450000],
            ['description' => 'Monthly hosting and care', 'detail' => 'Sample line item', 'quantity' => 3, 'unit' => 25000],
            ['description' => 'Extra page template', 'detail' => null, 'quantity' => 2, 'unit' => 40000],
        ];

        $client = [
            'Name' => 'Sample Client',
            'Company' => 'Sample Company Ltd',
            'Email' => 'client@example.com',
            'Address' => "1 Sample Street\nAccra, Ghana",
        ];

        return new DocumentData(
            type: $type,
            number: 'SAMPLE-'.$type->datePrefix().'-0001',
            issuedOn: $issued,
            currency: 'GHS',
            client: $client,
            lines: $lines,
            dueOn: $type === DocumentType::Invoice ? $issued->addDays(14) : null,
            discount: 10000,
            taxRate: 0.0,
            taxLabel: 'Tax',
            notes: match ($type) {
                DocumentType::OrderConfirmation => 'Sample note: work starts once the first payment is received.',
                DocumentType::Invoice => 'Sample note: payment is due within 14 days of the invoice date.',
                DocumentType::Receipt => 'Sample note: thank you for your payment.',
            },
            payment: $type === DocumentType::Receipt
                ? ['Method' => 'Sample bank transfer', 'Reference' => 'SAMPLE-REF-0001', 'Paid on' => $issued->format('j F Y')]
                : ($type === DocumentType::Invoice ? ['Pay by' => 'Sample bank transfer', 'Reference to quote' => 'SAMPLE-INV-0001'] : []),
            reference: null,
            sample: true,
        );
    }
}
