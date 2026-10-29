<?php

namespace App\Support\Blog;

use Illuminate\Support\Str;

/**
 * Plain text pulled from a block array for reading-time estimation and an
 * auto-generated excerpt when the author leaves one blank — never used
 * for the rendered article itself (M13.1, replaces the old Markdown-based
 * MarkdownRenderer helpers now that content is structured blocks).
 */
class BlockTextExtractor
{
    /**
     * Loosely-typed on purpose — this reads whatever `posts.content`
     * actually contains, which should always be sanitizer-clean but isn't
     * guaranteed to be by the type system alone.
     *
     * @param  array<int, array<string, mixed>>  $blocks
     */
    public function toPlainText(array $blocks): string
    {
        $parts = [];

        foreach ($blocks as $block) {
            $data = $block['data'] ?? [];

            $parts[] = match ($block['type'] ?? null) {
                'paragraph', 'callout' => strip_tags($data['html'] ?? ''),
                'heading' => $data['text'] ?? '',
                'quote' => $data['text'] ?? '',
                'list' => implode(' ', is_array($data['items'] ?? null) ? $data['items'] : []),
                'faq' => collect(is_array($data['items'] ?? null) ? $data['items'] : [])
                    ->map(fn ($i) => ($i['question'] ?? '').' '.($i['answer'] ?? ''))
                    ->implode(' '),
                'image_text' => ($data['heading'] ?? '').' '.strip_tags($data['html'] ?? ''),
                'columns' => strip_tags($data['left']['html'] ?? '').' '.strip_tags($data['right']['html'] ?? ''),
                default => '',
            };
        }

        // strip_tags() removes markup but leaves entities like `&nbsp;`
        // literal — the browser's contentEditable inserts those at bold/
        // italic boundaries, so they show up often enough to need decoding
        // before this text reaches a reading-time count or a visible excerpt.
        $text = html_entity_decode(implode(' ', array_filter($parts)), ENT_QUOTES);

        return trim(preg_replace('/\s+/', ' ', $text) ?? '');
    }

    public function readingTimeMinutes(array $blocks): int
    {
        $words = str_word_count($this->toPlainText($blocks));

        return max(1, (int) ceil($words / 200));
    }

    public function excerpt(array $blocks, int $limit = 200): string
    {
        return Str::limit($this->toPlainText($blocks), $limit);
    }
}
