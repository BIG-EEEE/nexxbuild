<?php

namespace App\Http\Requests\Admin;

use App\Models\Media;
use App\Rules\SafeSvg;
use Illuminate\Foundation\Http\FormRequest;

class StoreMediaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', Media::class);
    }

    public function rules(): array
    {
        return [
            // Deliberately "mimetypes:" (sniffs actual file content via
            // fileinfo), never "mimes:" (trusts the client-supplied
            // extension) — see MediaController::SAFE_EXTENSIONS for the
            // matching on-disk-extension allowlist this must stay in sync
            // with.
            'file' => [
                'required',
                'file',
                'max:'.config('media.max_upload_kb'),
                'mimetypes:image/jpeg,image/png,image/webp,image/svg+xml,application/pdf',
                new SafeSvg,
            ],
            'alt_text' => ['nullable', 'string', 'max:200'],
            'title' => ['nullable', 'string', 'max:150'],
            'caption' => ['nullable', 'string', 'max:200'],
            'description' => ['nullable', 'string', 'max:2000'],
        ];
    }

    public function messages(): array
    {
        $maxMb = (int) round(config('media.max_upload_kb') / 1024);

        return [
            'file.max' => "File exceeds the {$maxMb} MB limit for this Media Library.",
            'file.mimetypes' => 'Unsupported file type. Supported: JPEG, PNG, WebP, SVG, PDF.',
            'file.required' => 'Choose a file to upload.',
        ];
    }
}
