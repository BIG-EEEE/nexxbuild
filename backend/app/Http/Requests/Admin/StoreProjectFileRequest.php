<?php

namespace App\Http\Requests\Admin;

use App\Enums\FileCategory;
use App\Models\Project;
use App\Models\ProjectFile;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\Rule;

class StoreProjectFileRequest extends FormRequest
{
    /**
     * @var list<string>
     */
    private const DANGEROUS_EXTENSIONS = [
        'php', 'phtml', 'php3', 'php4', 'php5', 'php7', 'phar',
        'exe', 'bat', 'cmd', 'sh', 'com', 'scr', 'js', 'vbs', 'ps1', 'jar', 'msi', 'dll',
    ];

    public function authorize(): bool
    {
        /** @var Project $project */
        $project = $this->route('project');

        return $this->user()->can('createOn', [ProjectFile::class, $project]);
    }

    public function rules(): array
    {
        return [
            // Deliverables span a genuinely wide range of real file types
            // (PSD/AI, ZIP, PDF, Office docs, video, fonts) — an allowlist
            // narrow enough to be safe would also block legitimate agency
            // work. Since these live on the private disk and are only ever
            // served back via Storage::download() as an attachment (never
            // executed), the proportionate control is excluding the
            // specific extensions that are never a legitimate deliverable
            // and are the common malware/webshell vector (M16 audit).
            'file' => [
                'required',
                'file',
                'max:51200',
                function (string $attribute, UploadedFile $value, Closure $fail): void {
                    $extension = strtolower($value->getClientOriginalExtension());

                    if (in_array($extension, self::DANGEROUS_EXTENSIONS, true)) {
                        $fail('This file type is not allowed.');
                    }
                },
            ],
            'category' => ['required', Rule::in(FileCategory::values())],
            'client_visible' => ['boolean'],
        ];
    }
}
