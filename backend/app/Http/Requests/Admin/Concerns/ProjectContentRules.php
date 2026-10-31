<?php

namespace App\Http\Requests\Admin\Concerns;

use App\Models\Project;
use App\Support\Publishing\PublishChecks;
use Illuminate\Contracts\Validation\Validator;

/**
 * NexxBuild's extra project fields and the publication gate, shared by the create and update
 * requests. The fields mirror the website's `projectSchema` (frontend/src/lib/content/schema.ts).
 */
trait ProjectContentRules
{
    /**
     * @return array<string, mixed>
     */
    protected function contentRules(): array
    {
        return [
            'category_label' => ['nullable', 'string', 'max:120'],
            'context' => ['nullable', 'array', 'max:8'],
            'context.*' => ['nullable', 'string', 'max:1500'],
            'work' => ['nullable', 'array', 'max:12'],
            'work.*.title' => ['required_with:work.*.description', 'nullable', 'string', 'max:120'],
            'work.*.description' => ['required_with:work.*.title', 'nullable', 'string', 'max:600'],
            'solution' => ['nullable', 'array', 'max:8'],
            'solution.*' => ['nullable', 'string', 'max:1500'],
            // Verified results only; each needs a source and a permission recorded by the owner.
            'outcomes' => ['nullable', 'array', 'max:8'],
            'outcomes.*' => ['nullable', 'string', 'max:300'],
            'cover_alt' => ['nullable', 'string', 'max:200'],
            'cover_width' => ['nullable', 'integer', 'min:1', 'max:10000'],
            'cover_height' => ['nullable', 'integer', 'min:1', 'max:10000'],
            'permission_recorded' => ['sometimes', 'boolean'],
            'permission_note' => ['nullable', 'string', 'max:1000'],
            'technology_labels' => ['nullable', 'array'],
            'technology_labels.*' => ['nullable', 'string', 'max:60'],
            'mark_content_updated' => ['sometimes', 'boolean'],
            'seo.description' => ['nullable', 'string', 'max:'.PublishChecks::DESCRIPTION_MAX],
            'seo.og_title' => ['nullable', 'string', 'max:90'],
            'seo.og_description' => ['nullable', 'string', 'max:200'],
            'seo.og_image_alt' => ['nullable', 'string', 'max:200'],
            'seo.og_image_width' => ['nullable', 'integer', 'min:1', 'max:10000'],
            'seo.og_image_height' => ['nullable', 'integer', 'min:1', 'max:10000'],
        ];
    }

    /** Refuses to make a project public without recorded permission and valid search text. */
    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $v): void {
            // Headless mode only: the copied KMD behaviour is unchanged elsewhere (config/cms.php).
            if (! config('cms.headless') || $v->errors()->isNotEmpty() || ! $this->boolean('is_public')) {
                return;
            }

            $existing = $this->route('project');
            foreach (PublishChecks::projectBlockers($this->all(), $existing instanceof Project ? $existing : null) as $check) {
                $v->errors()->add($check['field'], $check['message']);
            }
        });
    }
}
