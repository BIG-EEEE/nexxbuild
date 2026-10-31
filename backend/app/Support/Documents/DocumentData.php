<?php

namespace App\Support\Documents;

use Carbon\CarbonInterface;

/**
 * Everything an order confirmation, invoice or receipt says, as plain values. The email and the PDF are both built
 * from this one object, so they can never disagree. Amounts are minor units (see Money); the totals are worked out here.
 *
 * @phpstan-type Line array{description: string, detail?: string|null, quantity: int, unit: int}
 */
final class DocumentData
{
    /**
     * @param  array<string, string|null>  $client  Label => value (Name, Company, Email, Address...). Empty values are skipped.
     * @param  list<array{description: string, detail?: string|null, quantity: int, unit: int}>  $lines
     * @param  array<string, string|null>  $payment  Label => value (Method, Reference, Paid on...). Empty values are skipped.
     */
    public function __construct(
        public readonly DocumentType $type,
        public readonly string $number,
        public readonly CarbonInterface $issuedOn,
        public readonly string $currency,
        public readonly array $client,
        public readonly array $lines,
        public readonly ?CarbonInterface $dueOn = null,
        public readonly int $discount = 0,
        public readonly float $taxRate = 0.0,
        public readonly string $taxLabel = 'Tax',
        public readonly ?string $notes = null,
        public readonly array $payment = [],
        public readonly ?string $reference = null,
        public readonly bool $sample = false,
    ) {}

    public function subtotal(): int
    {
        return array_sum(array_map(static fn (array $l) => $l['quantity'] * $l['unit'], $this->lines));
    }

    public function tax(): int
    {
        return (int) round(max(0, $this->subtotal() - $this->discount) * $this->taxRate / 100);
    }

    public function total(): int
    {
        return max(0, $this->subtotal() - $this->discount) + $this->tax();
    }

    /** What is still owed: nothing on a receipt, the full total on an invoice or an order confirmation. */
    public function balanceDue(): int
    {
        return $this->type === DocumentType::Receipt ? 0 : $this->total();
    }

    public function money(int $minor): string
    {
        return Money::format($minor, $this->currency);
    }

    /** The file name of the PDF, e.g. NexxBuild-Invoice-INV-2026-0001.pdf */
    public function filename(): string
    {
        $name = preg_replace('/[^A-Za-z0-9._-]+/', '-', 'NexxBuild '.$this->type->title().' '.$this->number);

        return trim((string) $name, '-').'.pdf';
    }

    /** @return array<string, string> Client facts with empty values dropped. */
    public function clientFacts(): array
    {
        return array_filter($this->client, 'filled');
    }

    /** @return array<string, string> */
    public function paymentFacts(): array
    {
        return array_filter($this->payment, 'filled');
    }
}
