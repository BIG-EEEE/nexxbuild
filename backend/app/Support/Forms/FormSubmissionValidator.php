<?php

namespace App\Support\Forms;

use App\Models\Form;
use App\Models\FormField;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * The trust boundary for what a real visitor submitted (M17) — separate
 * from FormFieldSanitizer, which trusts the admin-defined SHAPE. Rules
 * are built dynamically from the form's own field definitions rather
 * than a fixed FormRequest, since every form has a different field set.
 * `required` is enforced in an `after()` hook rather than a plain
 * `required` rule so a conditionally-hidden field (its condition not
 * met) is never wrongly demanded — the exact FormRequest-can't-express
 * dynamic-visibility problem this class exists to solve.
 */
class FormSubmissionValidator
{
    /**
     * @return array<string, mixed>
     *
     * @throws ValidationException
     */
    public function validate(Form $form, Request $request): array
    {
        $fields = $form->fields;
        $rules = [];

        foreach ($fields as $field) {
            if ($field->type === 'repeater') {
                $rules[$field->name] = ['nullable', 'array'];
                foreach ($this->repeaterRules($field) as $key => $subRules) {
                    $rules[$key] = $subRules;
                }
                continue;
            }

            [$key, $fieldRules] = $this->baseRules($field);
            $rules[$key] = $fieldRules;
        }

        $validator = Validator::make($request->all(), $rules);

        $validator->after(function ($validator) use ($fields, $request) {
            foreach ($fields as $field) {
                if (! $this->isVisible($field, $request->all())) {
                    continue;
                }

                if ($field->type === 'repeater') {
                    $this->validateRepeaterRequired($field, $request, $validator);

                    continue;
                }

                if (! ($field->validation['required'] ?? false)) {
                    continue;
                }

                $blank = in_array($field->type, FormFieldTypes::FILE_TYPES, true)
                    ? ! $request->hasFile($field->name)
                    : blank($request->input($field->name));

                if ($blank) {
                    $validator->errors()->add($field->name, "{$field->label} is required.");
                }
            }
        });

        return $validator->validate();
    }

    public function isVisible(FormField $field, array $data): bool
    {
        $logic = $field->conditional_logic;

        if (! $logic) {
            return true;
        }

        $actual = $data[$logic['field']] ?? null;
        $expected = $logic['value'];

        return match ($logic['operator']) {
            'equals' => (string) $actual === $expected,
            'not_equals' => (string) $actual !== $expected,
            'contains' => is_string($actual) && str_contains($actual, $expected),
            'selected' => is_array($actual) ? in_array($expected, $actual, true) : (string) $actual === $expected,
            'greater_than' => is_numeric($actual) && (float) $actual > (float) $expected,
            'less_than' => is_numeric($actual) && (float) $actual < (float) $expected,
            default => true,
        };
    }

    /**
     * Per-row rules for a repeater's sub-fields, keyed with Laravel's `*`
     * wildcard so they apply uniformly to every submitted row regardless
     * of how many the client added.
     *
     * @return array<string, array<int, mixed>>
     */
    private function repeaterRules(FormField $field): array
    {
        $rules = [];

        foreach ((array) $field->options as $sub) {
            $key = "{$field->name}.*.{$sub['name']}";

            $rules[$key] = match ($sub['type']) {
                'email' => ['nullable', 'email'],
                'url' => ['nullable', 'url'],
                'number', 'rating' => ['nullable', 'numeric'],
                'date' => ['nullable', 'date'],
                'checkbox' => ['nullable', 'boolean'],
                'multiselect', 'checkbox_group' => ['nullable', 'array'],
                'file' => ['nullable', 'file', 'max:5120'],
                'multi_file' => ['nullable', 'array', 'max:5'],
                default => ['nullable', 'string'],
            };
        }

        return $rules;
    }

    /**
     * A repeater itself can be required ("add at least one Service") and
     * each row can require specific sub-fields ("every Service needs a
     * name") — both enforced here since Laravel's static rule list can't
     * express "required only within rows that exist."
     */
    private function validateRepeaterRequired(FormField $field, Request $request, $validator): void
    {
        $rows = (array) $request->input($field->name, []);
        $fileRows = (array) $request->file($field->name, []);

        if (($field->validation['required'] ?? false) && $rows === [] && $fileRows === []) {
            $validator->errors()->add($field->name, "At least one {$field->label} entry is required.");

            return;
        }

        $rowCount = max(count($rows), count($fileRows));

        foreach ((array) $field->options as $sub) {
            if (! ($sub['required'] ?? false)) {
                continue;
            }

            for ($i = 0; $i < $rowCount; $i++) {
                $isFile = in_array($sub['type'], FormFieldTypes::FILE_TYPES, true);
                $blank = $isFile
                    ? ! isset($fileRows[$i][$sub['name']])
                    : blank($rows[$i][$sub['name']] ?? null);

                if ($blank) {
                    $validator->errors()->add(
                        "{$field->name}.{$i}.{$sub['name']}",
                        "{$sub['label']} is required for each {$field->label} entry."
                    );
                }
            }
        }
    }

    /**
     * @return array{0: string, 1: array<int, mixed>}
     */
    private function baseRules(FormField $field): array
    {
        $v = $field->validation ?? [];
        $key = $field->name;
        $rules = ['nullable'];

        switch ($field->type) {
            case 'email':
                $rules[] = 'email';
                break;
            case 'url':
                $rules[] = 'url';
                break;
            case 'number':
            case 'rating':
                $rules[] = 'numeric';
                break;
            case 'date':
            case 'datetime':
                $rules[] = 'date';
                break;
            case 'time':
                $rules[] = 'date_format:H:i';
                break;
            case 'checkbox':
            case 'consent':
                $rules[] = 'boolean';
                break;
            case 'select':
            case 'radio':
                if (! empty($field->options)) {
                    $rules[] = Rule::in(collect($field->options)->pluck('value')->all());
                }
                break;
            case 'multiselect':
            case 'checkbox_group':
                $rules[] = 'array';
                break;
            case 'file':
                $rules = ['nullable', 'file', 'max:'.($v['max_file_size_kb'] ?? 5120)];
                if (! empty($v['file_types'])) {
                    $rules[] = 'mimes:'.implode(',', $v['file_types']);
                }
                break;
            case 'multi_file':
                $rules = ['nullable', 'array', 'max:5'];
                break;
        }

        if (! in_array($field->type, FormFieldTypes::FILE_TYPES, true)) {
            if (is_int($v['min'] ?? null)) {
                $rules[] = "min:{$v['min']}";
            }
            if (is_int($v['max'] ?? null)) {
                $rules[] = "max:{$v['max']}";
            }
        }

        return [$key, $rules];
    }
}
