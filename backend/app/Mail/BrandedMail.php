<?php

namespace App\Mail;

use App\Support\Brand;
use Illuminate\Notifications\Messages\MailMessage;

/**
 * Builds a NexxBuild email: one layout per look (mail/branded-modern, mail/branded-classic, plus a plain-text
 * twin), assembled from plain parts, so no notification or mailable carries its own HTML. Every string is
 * escaped by the view; links are limited to http(s) URLs.
 */
final class BrandedMail
{
    private string $preheader = '';

    private ?string $greeting = null;

    private ?string $style = null;

    /** @var list<array<string, mixed>> */
    private array $blocks = [];

    private function __construct(private readonly string $subject) {}

    public static function make(string $subject): self
    {
        return new self($subject);
    }

    /** Force a look instead of the configured one (used by previews). */
    public function style(?string $style): self
    {
        $this->style = in_array($style, Brand::STYLES, true) ? $style : null;

        return $this;
    }

    public function preheader(string $text): self
    {
        $this->preheader = $text;

        return $this;
    }

    public function greeting(string $text): self
    {
        $this->greeting = $text;

        return $this;
    }

    public function line(string $text): self
    {
        $this->blocks[] = ['type' => 'line', 'text' => $text];

        return $this;
    }

    /** The reference, shown large so it is easy to quote back to us. */
    public function reference(string $label, string $value): self
    {
        $this->blocks[] = ['type' => 'reference', 'label' => $label, 'value' => $value];

        return $this;
    }

    /**
     * A titled list of facts. Empty values are skipped.
     *
     * @param  array<string, string|null>  $rows
     */
    public function details(string $title, array $rows): self
    {
        $rows = array_filter($rows, fn ($v) => filled($v));
        if ($rows !== []) {
            $this->blocks[] = ['type' => 'details', 'title' => $title, 'rows' => $rows];
        }

        return $this;
    }

    public function action(string $label, string $url): self
    {
        if (preg_match('#^https?://#i', $url) === 1) {
            $this->blocks[] = ['type' => 'action', 'label' => $label, 'url' => $url];
        }

        return $this;
    }

    public function note(string $text): self
    {
        $this->blocks[] = ['type' => 'note', 'text' => $text];

        return $this;
    }

    public function subject(): string
    {
        return $this->subject;
    }

    /** @return array<string, mixed> The values both layouts are rendered with. */
    public function payload(): array
    {
        return [
            'subject' => $this->subject,
            'preheader' => $this->preheader,
            'greeting' => $this->greeting,
            'blocks' => $this->blocks,
            'brand' => Brand::company(),
            'palette' => Brand::palette(),
        ];
    }

    /** The HTML view name for the chosen look. */
    public function htmlView(): string
    {
        return 'mail.branded-'.($this->style ?? Brand::style());
    }

    public function html(): string
    {
        return view($this->htmlView(), $this->payload())->render();
    }

    public function text(): string
    {
        return view('mail.branded-text', $this->payload())->render();
    }

    public function toMailMessage(): MailMessage
    {
        return (new MailMessage)
            ->subject($this->subject)
            ->view([$this->htmlView(), 'mail.branded-text'], $this->payload());
    }
}
