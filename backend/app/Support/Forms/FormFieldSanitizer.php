<?php

namespace App\Support\Forms;

use Illuminate\Support\Str;

/**
 * The trust boundary for a submitted field-definition array (M17) — same
 * "never trust a client payload, drop anything malformed rather than
 * fail the whole save" posture as App\Support\Blog\BlockSanitizer. This
 * sanitizes the SHAPE of a form (what fields exist, their type/options/
 * validation config) — FormSubmissionValidator is the separate boundary
 * for an actual visitor's submitted DATA against that shape.
 */
class FormFieldSanitizer
{
    /**
     * @param  array<int, mixed>  $fields
     * @param  int  $stepCount  number of steps this form actually has (0 if not multistep) — a field's step_index must be in range or it's dropped to "no step"
     * @return array<int, array{type: string, name: string, label: string, placeholder: ?string, help_text: ?string, options: ?array, validation: array, conditional_logic: ?array, width: string, order: int, step_index: ?int}>
     */
    public function sanitize(array $fields, int $stepCount = 0): array
    {
        $seenNames = [];
        $clean = [];

        foreach ($fields as $field) {
            if (! is_array($field) || ! in_array($field['type'] ?? null, FormFieldTypes::ALL, true)) {
                continue;
            }

            $type = $field['type'];
            $name = $this->sanitizeName($field['name'] ?? null);
            $label = is_string($field['label'] ?? null) ? trim($field['label']) : '';

            if ($name === null || $label === '' || in_array($name, $seenNames, true)) {
                continue;
            }

            $seenNames[] = $name;

            $stepIndex = is_int($field['step_index'] ?? null) && $field['step_index'] >= 0 && $field['step_index'] < $stepCount
                ? $field['step_index']
                : null;

            $clean[] = [
                'type' => $type,
                'name' => $name,
                'label' => Str::limit($label, 120, ''),
                'placeholder' => $this->nullableString($field['placeholder'] ?? null, 120),
                'help_text' => $this->nullableString($field['help_text'] ?? null, 300),
                'options' => match (true) {
                    in_array($type, FormFieldTypes::CHOICE_TYPES, true) => $this->sanitizeOptions($field['options'] ?? null),
                    $type === 'repeater' => $this->sanitizeSubFields($field['options'] ?? null),
                    default => null,
                },
                'validation' => $this->sanitizeValidation($field['validation'] ?? null, $type),
                'conditional_logic' => $this->sanitizeConditionalLogic($field['conditional_logic'] ?? null),
                'width' => in_array($field['width'] ?? null, FormFieldTypes::WIDTHS, true) ? $field['width'] : 'full',
                'order' => count($clean),
                'step_index' => $stepIndex,
            ];
        }

        // Second pass — a conditional_logic.field referencing a name that
        // didn't survive sanitization (or never existed) is meaningless;
        // strip it rather than let the public renderer key off a ghost
        // field that will never be present in submitted data.
        return array_map(function (array $field) use ($seenNames) {
            if ($field['conditional_logic'] !== null && ! in_array($field['conditional_logic']['field'], $seenNames, true)) {
                $field['conditional_logic'] = null;
            }

            return $field;
        }, $clean);
    }

    private function sanitizeName(mixed $value): ?string
    {
        if (! is_string($value) || $value === '') {
            return null;
        }

        $value = Str::of($value)->limit(60, '')->toString();

        return preg_match('/^[a-zA-Z0-9_-]+$/', $value) ? $value : null;
    }

    private function nullableString(mixed $value, int $limit): ?string
    {
        if (! is_string($value) || trim($value) === '') {
            return null;
        }

        return Str::limit(trim(strip_tags($value)), $limit, '');
    }

    /**
     * @return array<int, array{label: string, value: string}>|null
     */
    private function sanitizeOptions(mixed $options): ?array
    {
        $clean = collect(is_array($options) ? $options : [])
            ->map(function ($opt) {
                if (! is_array($opt)) {
                    return null;
                }
                $label = is_string($opt['label'] ?? null) ? trim($opt['label']) : '';
                $value = is_string($opt['value'] ?? null) ? trim($opt['value']) : $label;

                return $label === '' ? null : ['label' => Str::limit($label, 100, ''), 'value' => Str::limit($value, 100, '')];
            })
            ->filter()
            ->values()
            ->all();

        return $clean === [] ? null : $clean;
    }

    /**
     * A repeater's `options` holds the schema for one row rather than a
     * label/value list — each entry is itself a mini field definition
     * (name/label/type[/required]), one level deep only (a sub-field can
     * never itself be `repeater`).
     *
     * @return array<int, array{name: string, label: string, type: string, required: bool}>|null
     */
    private function sanitizeSubFields(mixed $subFields): ?array
    {
        $seen = [];
        $clean = collect(is_array($subFields) ? $subFields : [])
            ->map(function ($sub) use (&$seen) {
                if (! is_array($sub) || ! in_array($sub['type'] ?? null, FormFieldTypes::REPEATER_SUB_TYPES, true)) {
                    return null;
                }
                $name = $this->sanitizeName($sub['name'] ?? null);
                $label = is_string($sub['label'] ?? null) ? trim($sub['label']) : '';

                if ($name === null || $label === '' || in_array($name, $seen, true)) {
                    return null;
                }
                $seen[] = $name;

                return [
                    'name' => $name,
                    'label' => Str::limit($label, 120, ''),
                    'type' => $sub['type'],
                    'required' => (bool) ($sub['required'] ?? false),
                ];
            })
            ->filter()
            ->values()
            ->all();

        return $clean === [] ? null : $clean;
    }

    /**
     * @return array{required: bool, min: ?int, max: ?int, file_types: ?array<int, string>, max_file_size_kb: ?int}
     */
    private function sanitizeValidation(mixed $validation, string $type): array
    {
        $v = is_array($validation) ? $validation : [];

        $result = [
            'required' => (bool) ($v['required'] ?? false),
            'min' => is_numeric($v['min'] ?? null) ? (int) $v['min'] : null,
            'max' => is_numeric($v['max'] ?? null) ? (int) $v['max'] : null,
            'file_types' => null,
            'max_file_size_kb' => null,
        ];

        if (in_array($type, FormFieldTypes::FILE_TYPES, true)) {
            // A fixed, safe allow-list — never trusts an admin-typed
            // extension straight into a MIME rule (same anti-polyglot
            // posture MediaController::SAFE_EXTENSIONS already documents).
            $allowed = [
                'pdf', 'doc', 'docx', 'jpg', 'jpeg', 'png', 'webp', 'svg',
                'xls', 'xlsx', 'csv', 'mp4', 'mov', 'webm',
            ];
            $requested = collect(is_array($v['file_types'] ?? null) ? $v['file_types'] : [])
                ->filter(fn ($t) => is_string($t) && in_array(strtolower($t), $allowed, true))
                ->map(fn ($t) => strtolower($t))
                ->unique()
                ->values()
                ->all();
            $result['file_types'] = $requested === [] ? $allowed : $requested;
            $result['max_file_size_kb'] = is_numeric($v['max_file_size_kb'] ?? null)
                ? min(10240, max(1, (int) $v['max_file_size_kb']))
                : 5120;
        }

        return $result;
    }

    /**
     * @return array{field: string, operator: string, value: string}|null
     */
    private function sanitizeConditionalLogic(mixed $logic): ?array
    {
        if (! is_array($logic)) {
            return null;
        }

        $field = $this->sanitizeName($logic['field'] ?? null);
        $operator = in_array($logic['operator'] ?? null, FormFieldTypes::CONDITIONAL_OPERATORS, true) ? $logic['operator'] : null;
        $value = is_scalar($logic['value'] ?? null) ? Str::limit((string) $logic['value'], 100, '') : '';

        return ($field && $operator) ? ['field' => $field, 'operator' => $operator, 'value' => $value] : null;
    }
}
