<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

/**
 * Bounds are deliberately conservative, not arbitrary: intervals cap at a
 * week (168h) since anything longer defeats the point of a periodic check,
 * and the upload limit is validated against this server's own real
 * upload_max_filesize/post_max_size ceiling in withValidator() below — a
 * Super Admin setting this above what PHP itself will accept would just
 * produce a confusing failure on the next upload, not a working larger
 * limit.
 */
class UpdatePlatformOperationsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('manage-settings');
    }

    public function rules(): array
    {
        return [
            'update_check_interval_hours' => ['nullable', 'integer', 'min:1', 'max:168'],
            'license_validation_interval_hours' => ['nullable', 'integer', 'min:1', 'max:168'],
            'media_max_upload_kb' => ['nullable', 'integer', 'min:100'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            $requested = $this->input('media_max_upload_kb');

            if ($requested === null) {
                return;
            }

            $serverMaxKb = min(
                $this->parseIniKb(ini_get('upload_max_filesize')),
                $this->parseIniKb(ini_get('post_max_size')),
            );

            if ($serverMaxKb > 0 && (int) $requested > $serverMaxKb) {
                $validator->errors()->add(
                    'media_max_upload_kb',
                    "This server's own upload_max_filesize/post_max_size ceiling is {$serverMaxKb} KB — a higher application limit would never actually apply.",
                );
            }
        });
    }

    private function parseIniKb(string|false $value): int
    {
        if (! $value) {
            return 0;
        }

        $value = trim($value);
        $unit = strtolower(substr($value, -1));
        $number = (int) $value;

        return match ($unit) {
            'g' => $number * 1024 * 1024,
            'm' => $number * 1024,
            'k' => $number,
            default => intdiv($number, 1024),
        };
    }
}
