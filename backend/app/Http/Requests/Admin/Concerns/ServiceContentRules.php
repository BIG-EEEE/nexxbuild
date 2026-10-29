<?php

namespace App\Http\Requests\Admin\Concerns;

use App\Models\Service;
use App\Support\Publishing\PublishChecks;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Validation\Rule;

/**
 * NexxBuild's extra service fields and publish rules, shared by the create and update requests.
 * The field list mirrors the website's `serviceSchema` (frontend/src/lib/content/schema.ts).
 */
trait ServiceContentRules
{
    /**
     * Overrides and additions to the base service rules.
     *
     * @return array<string, mixed>
     */
    protected function contentRules(): array
    {
        $internalPathOrHttps = static function (string $attribute, mixed $value, \Closure $fail): void {
            if ($value === null || $value === '') {
                return;
            }
            $ok = (is_string($value) && str_starts_with($value, '/') && ! str_starts_with($value, '//') && ! preg_match('/[\s\\\\]/', $value))
                || (is_string($value) && str_starts_with($value, 'https://') && filter_var($value, FILTER_VALIDATE_URL));
            if (! $ok) {
                $fail('Use a path on this site such as /contact, or a full https:// address.');
            }
        };

        return [
            'tier' => ['sometimes', Rule::in(['primary', 'supporting'])],
            'hero_heading' => ['nullable', 'string', 'max:160'],
            'hero_intro' => ['nullable', 'array', 'max:6'],
            'hero_intro.*' => ['nullable', 'string', 'max:1200'],
            'problems' => ['nullable', 'array', 'max:12'],
            'problems.*' => ['nullable', 'string', 'max:300'],
            'deliverables' => ['nullable', 'array', 'max:20'],
            'deliverables.*.title' => ['required_with:deliverables.*.description', 'nullable', 'string', 'max:120'],
            'deliverables.*.description' => ['required_with:deliverables.*.title', 'nullable', 'string', 'max:500'],
            'process_steps' => ['nullable', 'array', 'max:12'],
            'process_steps.*.title' => ['required_with:process_steps.*.description', 'nullable', 'string', 'max:120'],
            'process_steps.*.description' => ['required_with:process_steps.*.title', 'nullable', 'string', 'max:500'],
            'related_services' => ['nullable', 'array', 'max:6'],
            'related_services.*' => ['nullable', 'string', 'max:120', Rule::exists('services', 'slug')],
            'cta_label' => ['nullable', 'string', 'max:60', 'required_with:cta_href'],
            'cta_href' => ['nullable', 'string', 'max:255', 'required_with:cta_label', $internalPathOrHttps],
            'technology_labels' => ['nullable', 'array'],
            'technology_labels.*' => ['nullable', 'string', 'max:60'],
            'mark_content_updated' => ['sometimes', 'boolean'],
            'seo.description' => ['nullable', 'string', 'max:'.PublishChecks::DESCRIPTION_MAX],
            'seo.og_title' => ['nullable', 'string', 'max:90'],
            'seo.og_description' => ['nullable', 'string', 'max:200'],
            'seo.og_image_alt' => ['nullable', 'string', 'max:200'],
            'seo.og_image_width' => ['nullable', 'integer', 'min:1', 'max:10000'],
            'seo.og_image_height' => ['nullable', 'integer', 'min:1', 'max:10000'],
            'seo.canonical_url' => ['nullable', 'string', 'max:255', $internalPathOrHttps],
        ];
    }

    /** Refuses to publish a service the website would reject; reports each problem beside its field. */
    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $v): void {
            // The website-contract gate belongs to NexxBuild's headless mode (config/cms.php); the
            // copied KMD behaviour is left exactly as it was elsewhere.
            if (! config('cms.headless') || $v->errors()->isNotEmpty() || $this->input('status') !== 'published') {
                return;
            }
            foreach (PublishChecks::serviceBlockers($this->all()) as $check) {
                $v->errors()->add($check['field'], $check['message']);
            }
        });
    }

    /** A service cannot relate to itself. */
    protected function withoutSelf(array $slugs, ?Service $service): array
    {
        return array_values(array_filter($slugs, static fn ($s) => $s !== $service?->slug));
    }
}
