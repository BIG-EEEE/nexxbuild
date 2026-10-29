<?php

namespace App\Support\Blog;

use App\Models\Form;
use App\Models\Product;
use App\Models\Project;
use App\Models\Service;
use App\Models\Testimonial;
use Illuminate\Support\Str;

/**
 * The actual security boundary for block content (M13.1 §16) — never
 * trust a client-submitted block payload. Every block is validated
 * against its own schema; a block with a missing required field, an
 * unknown type, or an invalid reference is dropped rather than allowed
 * to corrupt the article — "fail gracefully", not "fail the whole save".
 *
 * Rich-text fields go through a small allow-listed-tag + safe-href pass
 * rather than a full HTML sanitizer library — the tag set is tiny and
 * fixed (b/strong/i/em/u/a/br), so a general-purpose purifier would be
 * more machinery than the actual surface needs.
 */
class BlockSanitizer
{
    private const RICH_TEXT_TAGS = '<b><strong><i><em><u><a><br>';

    /**
     * @param  array<int, mixed>  $blocks
     * @return array<int, array{id: string, type: string, data: array<string, mixed>}>
     */
    public function sanitize(array $blocks): array
    {
        $clean = [];

        foreach ($blocks as $block) {
            if (! is_array($block) || ! isset($block['type']) || ! in_array($block['type'], BlockTypes::ALL, true)) {
                continue;
            }

            $data = is_array($block['data'] ?? null) ? $block['data'] : [];
            $sanitized = $this->sanitizeByType($block['type'], $data);

            if ($sanitized === null) {
                continue;
            }

            $clean[] = [
                'id' => is_string($block['id'] ?? null) ? $block['id'] : (string) Str::uuid(),
                'type' => $block['type'],
                'data' => $sanitized,
            ];
        }

        return $clean;
    }

    /**
     * @return array<string, mixed>|null null means "drop this block".
     */
    private function sanitizeByType(string $type, array $data): ?array
    {
        return match ($type) {
            'paragraph' => $this->requireRichText($data, 'html'),
            'heading' => $this->sanitizeHeading($data),
            'image' => $this->sanitizeImage($data),
            'gallery' => $this->sanitizeGallery($data),
            'video' => $this->sanitizeVideo($data),
            'quote' => $this->sanitizeQuote($data),
            'callout' => $this->sanitizeCallout($data),
            'divider' => [],
            'list' => $this->sanitizeList($data),
            'table' => $this->sanitizeTable($data),
            'button' => $this->sanitizeButton($data),
            'embed' => $this->sanitizeEmbed($data),
            'image_text' => $this->sanitizeImageText($data),
            'columns' => $this->sanitizeColumns($data),
            'faq' => $this->sanitizeFaq($data),
            'related_services' => $this->sanitizeRelated($data, 'service_ids', Service::class),
            'related_projects' => $this->sanitizeRelated($data, 'project_ids', Project::class),
            'related_products' => $this->sanitizeRelated($data, 'product_ids', Product::class),
            'hero' => $this->sanitizeHero($data),
            'cta' => $this->sanitizeCta($data),
            'stats' => $this->sanitizeStats($data),
            'logo_cloud' => $this->sanitizeLogoCloud($data),
            'card_grid' => $this->sanitizeCardGrid($data),
            'carousel' => $this->sanitizeCarousel($data),
            'tabs' => $this->sanitizeTabs($data),
            'timeline' => $this->sanitizeTimeline($data),
            'testimonials' => $this->sanitizeRelated($data, 'testimonial_ids', Testimonial::class),
            'form' => $this->sanitizeForm($data),
            default => null,
        };
    }

    private function richText(mixed $value): string
    {
        if (! is_string($value)) {
            return '';
        }

        $stripped = strip_tags($value, self::RICH_TEXT_TAGS);

        // strip_tags() only removes disallowed *tags* — an `<a href="
        // javascript:...">` inside an allowed tag survives it, so hrefs
        // are re-validated separately against a safe-scheme allow-list.
        return preg_replace_callback(
            '/<a\s+[^>]*href=["\']([^"\']*)["\'][^>]*>/i',
            function (array $m) {
                $href = $m[1];
                $safe = str_starts_with($href, 'http://')
                    || str_starts_with($href, 'https://')
                    || str_starts_with($href, '/')
                    || str_starts_with($href, '#')
                    || str_starts_with($href, 'mailto:');

                return $safe ? '<a href="'.e($href).'">' : '<span>';
            },
            $stripped
        ) ?? strip_tags($stripped);
    }

    private function requireRichText(array $data, string $key): ?array
    {
        $html = $this->richText($data[$key] ?? null);

        return trim(strip_tags($html)) === '' ? null : [$key => $html];
    }

    private function sanitizeHeading(array $data): ?array
    {
        $text = is_string($data['text'] ?? null) ? trim($data['text']) : '';
        $level = in_array($data['level'] ?? null, [2, 3, 4], true) ? $data['level'] : 2;

        return $text === '' ? null : ['text' => Str::limit($text, 160, ''), 'level' => $level];
    }

    private function safeMediaPath(mixed $value): ?string
    {
        if (! is_string($value) || $value === '') {
            return null;
        }

        // Media paths are always root-relative (M6 convention) — never an
        // absolute external URL smuggled in as a "featured image".
        return str_starts_with($value, '/') ? $value : null;
    }

    private function sanitizeImage(array $data): ?array
    {
        $src = $this->safeMediaPath($data['src'] ?? null);

        if (! $src) {
            return null;
        }

        return [
            'src' => $src,
            'alt' => is_string($data['alt'] ?? null) ? Str::limit(trim($data['alt']), 200, '') : '',
            'caption' => is_string($data['caption'] ?? null) && $data['caption'] !== '' ? Str::limit(trim($data['caption']), 200, '') : null,
            'credit' => is_string($data['credit'] ?? null) && $data['credit'] !== '' ? Str::limit(trim($data['credit']), 120, '') : null,
        ];
    }

    private function sanitizeGallery(array $data): ?array
    {
        $images = collect(is_array($data['images'] ?? null) ? $data['images'] : [])
            ->map(function ($item) {
                if (! is_array($item)) {
                    return null;
                }
                $src = $this->safeMediaPath($item['src'] ?? null);

                return $src ? [
                    'src' => $src,
                    'alt' => is_string($item['alt'] ?? null) ? Str::limit(trim($item['alt']), 200, '') : '',
                    'caption' => is_string($item['caption'] ?? null) && $item['caption'] !== '' ? Str::limit(trim($item['caption']), 200, '') : null,
                ] : null;
            })
            ->filter()
            ->values()
            ->all();

        return $images === [] ? null : ['images' => $images];
    }

    private function sanitizeVideo(array $data): ?array
    {
        $url = is_string($data['url'] ?? null) ? trim($data['url']) : '';
        $provider = $this->detectEmbedProvider($url);

        if (! $provider) {
            return null;
        }

        return [
            'provider' => $provider,
            'url' => $url,
            'caption' => is_string($data['caption'] ?? null) && $data['caption'] !== '' ? Str::limit(trim($data['caption']), 200, '') : null,
        ];
    }

    private function sanitizeQuote(array $data): ?array
    {
        $text = is_string($data['text'] ?? null) ? trim(strip_tags($data['text'])) : '';

        if ($text === '') {
            return null;
        }

        return [
            'text' => Str::limit($text, 600, ''),
            'attribution' => is_string($data['attribution'] ?? null) && $data['attribution'] !== '' ? Str::limit(trim($data['attribution']), 120, '') : null,
            'source' => is_string($data['source'] ?? null) && $data['source'] !== '' ? Str::limit(trim($data['source']), 120, '') : null,
        ];
    }

    private function sanitizeCallout(array $data): ?array
    {
        $variant = in_array($data['variant'] ?? null, ['info', 'tip', 'warning', 'success', 'important'], true)
            ? $data['variant'] : 'info';
        $rich = $this->requireRichText($data, 'html');

        return $rich === null ? null : ['variant' => $variant, 'html' => $rich['html']];
    }

    private function sanitizeList(array $data): ?array
    {
        $style = in_array($data['style'] ?? null, ['bullet', 'numbered', 'checklist'], true) ? $data['style'] : 'bullet';
        $items = collect(is_array($data['items'] ?? null) ? $data['items'] : [])
            ->filter(fn ($i) => is_string($i) && trim($i) !== '')
            ->map(fn ($i) => Str::limit(trim(strip_tags($i)), 300, ''))
            ->values()
            ->all();

        return $items === [] ? null : ['style' => $style, 'items' => $items];
    }

    private function sanitizeTable(array $data): ?array
    {
        $headers = collect(is_array($data['headers'] ?? null) ? $data['headers'] : [])
            ->map(fn ($h) => is_string($h) ? Str::limit(trim(strip_tags($h)), 100, '') : '')
            ->values()
            ->all();

        $rows = collect(is_array($data['rows'] ?? null) ? $data['rows'] : [])
            ->map(fn ($row) => collect(is_array($row) ? $row : [])
                ->map(fn ($cell) => is_string($cell) ? Str::limit(trim(strip_tags($cell)), 300, '') : '')
                ->values()
                ->all())
            ->values()
            ->all();

        return $headers === [] && $rows === [] ? null : ['headers' => $headers, 'rows' => $rows];
    }

    private function safeUrl(mixed $value): ?string
    {
        if (! is_string($value) || trim($value) === '') {
            return null;
        }

        $value = trim($value);
        $safe = str_starts_with($value, 'http://')
            || str_starts_with($value, 'https://')
            || str_starts_with($value, '/')
            || str_starts_with($value, '#')
            || str_starts_with($value, 'mailto:');

        return $safe ? $value : null;
    }

    private function sanitizeButton(array $data): ?array
    {
        $label = is_string($data['label'] ?? null) ? trim($data['label']) : '';
        $url = $this->safeUrl($data['url'] ?? null);

        if ($label === '' || $url === null) {
            return null;
        }

        return [
            'label' => Str::limit($label, 60, ''),
            'url' => $url,
            'newTab' => (bool) ($data['newTab'] ?? false),
            'variant' => in_array($data['variant'] ?? null, ['primary', 'secondary'], true) ? $data['variant'] : 'primary',
        ];
    }

    private function detectEmbedProvider(string $url): ?string
    {
        if (preg_match('#^https://(www\.)?(youtube\.com|youtu\.be)/#i', $url)) {
            return 'youtube';
        }

        if (preg_match('#^https://(www\.)?vimeo\.com/#i', $url)) {
            return 'vimeo';
        }

        return null;
    }

    private function sanitizeEmbed(array $data): ?array
    {
        $url = is_string($data['url'] ?? null) ? trim($data['url']) : '';
        $provider = $this->detectEmbedProvider($url);

        return $provider ? ['provider' => $provider, 'url' => $url] : null;
    }

    private function sanitizeImageText(array $data): ?array
    {
        $src = $this->safeMediaPath($data['image'] ?? null);
        $heading = is_string($data['heading'] ?? null) ? trim($data['heading']) : '';
        $rich = $this->richText($data['html'] ?? null);

        if (! $src && $heading === '' && trim(strip_tags($rich)) === '') {
            return null;
        }

        $ctaUrl = $this->safeUrl($data['ctaUrl'] ?? null);

        return [
            'image' => $src,
            'imageAlt' => is_string($data['imageAlt'] ?? null) ? Str::limit(trim($data['imageAlt']), 200, '') : '',
            'heading' => Str::limit($heading, 160, ''),
            'html' => $rich,
            'ctaLabel' => $ctaUrl && is_string($data['ctaLabel'] ?? null) && $data['ctaLabel'] !== '' ? Str::limit(trim($data['ctaLabel']), 60, '') : null,
            'ctaUrl' => $ctaUrl,
            'imagePosition' => ($data['imagePosition'] ?? null) === 'right' ? 'right' : 'left',
        ];
    }

    private function sanitizeColumns(array $data): ?array
    {
        $left = $this->sanitizeColumn(is_array($data['left'] ?? null) ? $data['left'] : []);
        $right = $this->sanitizeColumn(is_array($data['right'] ?? null) ? $data['right'] : []);

        return ($left === null && $right === null) ? null : [
            'left' => $left ?? ['heading' => '', 'html' => ''],
            'right' => $right ?? ['heading' => '', 'html' => ''],
        ];
    }

    /**
     * @param  array<string, mixed>  $column
     * @return array{heading: string, html: string}|null
     */
    private function sanitizeColumn(array $column): ?array
    {
        $heading = is_string($column['heading'] ?? null) ? trim($column['heading']) : '';
        $html = $this->richText($column['html'] ?? null);

        if ($heading === '' && trim(strip_tags($html)) === '') {
            return null;
        }

        return ['heading' => Str::limit($heading, 120, ''), 'html' => $html];
    }

    private function sanitizeFaq(array $data): ?array
    {
        $items = collect(is_array($data['items'] ?? null) ? $data['items'] : [])
            ->map(function ($item) {
                if (! is_array($item)) {
                    return null;
                }
                $question = is_string($item['question'] ?? null) ? trim(strip_tags($item['question'])) : '';
                $answer = is_string($item['answer'] ?? null) ? trim(strip_tags($item['answer'])) : '';

                return ($question !== '' && $answer !== '')
                    ? ['question' => Str::limit($question, 200, ''), 'answer' => Str::limit($answer, 1000, '')]
                    : null;
            })
            ->filter()
            ->values()
            ->all();

        return $items === [] ? null : ['items' => $items];
    }

    /**
     * A stored icon key (e.g. "shield-check") is resolved client-side
     * against a fixed registry — an unrecognised key safely falls back to
     * a default icon, never raw markup, so the only thing worth
     * constraining here is the string shape itself.
     */
    private function safeIconKey(mixed $value): ?string
    {
        if (! is_string($value) || $value === '') {
            return null;
        }

        return preg_match('/^[a-z0-9-]{1,60}$/', $value) ? $value : null;
    }

    private function sanitizeHero(array $data): ?array
    {
        $headline = is_string($data['headline'] ?? null) ? trim($data['headline']) : '';

        if ($headline === '') {
            return null;
        }

        $primaryUrl = $this->safeUrl($data['primaryUrl'] ?? null);
        $secondaryUrl = $this->safeUrl($data['secondaryUrl'] ?? null);

        return [
            'eyebrow' => is_string($data['eyebrow'] ?? null) ? Str::limit(trim($data['eyebrow']), 60, '') : '',
            'headline' => Str::limit($headline, 160, ''),
            'subheading' => is_string($data['subheading'] ?? null) ? Str::limit(trim($data['subheading']), 300, '') : '',
            'image' => $this->safeMediaPath($data['image'] ?? null),
            'imageAlt' => is_string($data['imageAlt'] ?? null) ? Str::limit(trim($data['imageAlt']), 200, '') : '',
            'primaryLabel' => $primaryUrl && is_string($data['primaryLabel'] ?? null) && $data['primaryLabel'] !== '' ? Str::limit(trim($data['primaryLabel']), 60, '') : null,
            'primaryUrl' => $primaryUrl,
            'secondaryLabel' => $secondaryUrl && is_string($data['secondaryLabel'] ?? null) && $data['secondaryLabel'] !== '' ? Str::limit(trim($data['secondaryLabel']), 60, '') : null,
            'secondaryUrl' => $secondaryUrl,
        ];
    }

    private function sanitizeCta(array $data): ?array
    {
        $heading = is_string($data['heading'] ?? null) ? trim($data['heading']) : '';

        if ($heading === '') {
            return null;
        }

        $buttonUrl = $this->safeUrl($data['buttonUrl'] ?? null);

        return [
            'heading' => Str::limit($heading, 160, ''),
            'html' => $this->richText($data['html'] ?? null),
            'buttonLabel' => $buttonUrl && is_string($data['buttonLabel'] ?? null) && $data['buttonLabel'] !== '' ? Str::limit(trim($data['buttonLabel']), 60, '') : null,
            'buttonUrl' => $buttonUrl,
        ];
    }

    private function sanitizeStats(array $data): ?array
    {
        $items = collect(is_array($data['items'] ?? null) ? $data['items'] : [])
            ->map(function ($item) {
                if (! is_array($item)) {
                    return null;
                }
                $value = is_string($item['value'] ?? null) ? trim($item['value']) : '';
                $label = is_string($item['label'] ?? null) ? trim($item['label']) : '';

                return ($value !== '' && $label !== '')
                    ? ['value' => Str::limit($value, 30, ''), 'label' => Str::limit($label, 80, '')]
                    : null;
            })
            ->filter()
            ->values()
            ->all();

        return $items === [] ? null : ['items' => $items];
    }

    private function sanitizeLogoCloud(array $data): ?array
    {
        $items = collect(is_array($data['items'] ?? null) ? $data['items'] : [])
            ->map(function ($item) {
                if (! is_array($item)) {
                    return null;
                }
                $image = $this->safeMediaPath($item['image'] ?? null);

                return $image ? [
                    'image' => $image,
                    'alt' => is_string($item['alt'] ?? null) ? Str::limit(trim($item['alt']), 120, '') : '',
                    'url' => $this->safeUrl($item['url'] ?? null),
                ] : null;
            })
            ->filter()
            ->values()
            ->all();

        return $items === [] ? null : ['items' => $items];
    }

    private function sanitizeCardGrid(array $data): ?array
    {
        $columns = in_array($data['columns'] ?? null, [2, 3, 4], true) ? $data['columns'] : 3;

        $items = collect(is_array($data['items'] ?? null) ? $data['items'] : [])
            ->map(function ($item) {
                if (! is_array($item)) {
                    return null;
                }
                $heading = is_string($item['heading'] ?? null) ? trim($item['heading']) : '';

                if ($heading === '') {
                    return null;
                }

                $url = $this->safeUrl($item['url'] ?? null);

                return [
                    'icon' => $this->safeIconKey($item['icon'] ?? null),
                    'heading' => Str::limit($heading, 100, ''),
                    'text' => is_string($item['text'] ?? null) ? Str::limit(trim(strip_tags($item['text'])), 300, '') : '',
                    'url' => $url,
                    'label' => $url && is_string($item['label'] ?? null) && $item['label'] !== '' ? Str::limit(trim($item['label']), 60, '') : null,
                ];
            })
            ->filter()
            ->values()
            ->all();

        return $items === [] ? null : ['columns' => $columns, 'items' => $items];
    }

    private function sanitizeCarousel(array $data): ?array
    {
        $items = collect(is_array($data['items'] ?? null) ? $data['items'] : [])
            ->map(function ($item) {
                if (! is_array($item)) {
                    return null;
                }
                $image = $this->safeMediaPath($item['image'] ?? null);

                if (! $image) {
                    return null;
                }

                return [
                    'image' => $image,
                    'alt' => is_string($item['alt'] ?? null) ? Str::limit(trim($item['alt']), 200, '') : '',
                    'heading' => is_string($item['heading'] ?? null) && $item['heading'] !== '' ? Str::limit(trim($item['heading']), 160, '') : null,
                    'text' => is_string($item['text'] ?? null) && $item['text'] !== '' ? Str::limit(trim(strip_tags($item['text'])), 300, '') : null,
                ];
            })
            ->filter()
            ->values()
            ->all();

        return $items === [] ? null : ['items' => $items];
    }

    private function sanitizeTabs(array $data): ?array
    {
        $items = collect(is_array($data['items'] ?? null) ? $data['items'] : [])
            ->map(function ($item) {
                if (! is_array($item)) {
                    return null;
                }
                $label = is_string($item['label'] ?? null) ? trim($item['label']) : '';

                if ($label === '') {
                    return null;
                }

                return [
                    'label' => Str::limit($label, 60, ''),
                    'heading' => is_string($item['heading'] ?? null) ? Str::limit(trim($item['heading']), 160, '') : '',
                    'html' => $this->richText($item['html'] ?? null),
                ];
            })
            ->filter()
            ->values()
            ->all();

        return $items === [] ? null : ['items' => $items];
    }

    private function sanitizeTimeline(array $data): ?array
    {
        $items = collect(is_array($data['items'] ?? null) ? $data['items'] : [])
            ->map(function ($item) {
                if (! is_array($item)) {
                    return null;
                }
                $title = is_string($item['title'] ?? null) ? trim($item['title']) : '';

                if ($title === '') {
                    return null;
                }

                return [
                    'title' => Str::limit($title, 120, ''),
                    'date' => is_string($item['date'] ?? null) && $item['date'] !== '' ? Str::limit(trim($item['date']), 40, '') : null,
                    'text' => is_string($item['text'] ?? null) ? Str::limit(trim(strip_tags($item['text'])), 300, '') : '',
                ];
            })
            ->filter()
            ->values()
            ->all();

        return $items === [] ? null : ['items' => $items];
    }

    private function sanitizeForm(array $data): ?array
    {
        $id = $data['form_id'] ?? null;

        if (! (is_int($id) || (is_string($id) && ctype_digit($id)))) {
            return null;
        }

        // The block only ever stores a reference — never trust it still
        // points at a real form at render time either, which is exactly
        // why BlockHydrator re-resolves it fresh (same posture as
        // related_services/testimonials).
        return Form::query()->whereKey((int) $id)->exists() ? ['form_id' => (int) $id] : null;
    }

    /**
     * @param  class-string<Product|Project|Service|Testimonial>  $model
     */
    private function sanitizeRelated(array $data, string $key, string $model): ?array
    {
        $ids = collect(is_array($data[$key] ?? null) ? $data[$key] : [])
            ->filter(fn ($id) => is_int($id) || (is_string($id) && ctype_digit($id)))
            ->map(fn ($id) => (int) $id)
            ->values();

        if ($ids->isEmpty()) {
            return null;
        }

        // Only IDs that actually still exist survive — a deleted
        // service/project/product silently drops out rather than
        // rendering a broken reference (M13.1 §16).
        $existing = $model::query()->whereIn('id', $ids)->pluck('id')->all();
        $kept = $ids->filter(fn ($id) => in_array($id, $existing, true))->values()->all();

        return $kept === [] ? null : [$key => $kept];
    }
}
