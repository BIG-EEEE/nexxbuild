<?php

namespace App\Http\Requests\Admin;

use App\Models\TrustItem;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreTrustItemRequest extends FormRequest
{
    /**
     * A fixed, safe set of lucide-react icon names — not an arbitrary
     * string, so a Super Admin can't inject an icon that doesn't exist in
     * the bundle (M6 §1: content is customizable, the design system stays
     * controlled).
     */
    public const ICONS = ['Package', 'Globe', 'Layers', 'GitMerge', 'Zap', 'Shield', 'Users', 'Sparkles', 'Compass', 'MessageSquare'];

    public function authorize(): bool
    {
        return $this->user()->can('create', TrustItem::class);
    }

    public function rules(): array
    {
        return [
            'icon' => ['nullable', Rule::in(self::ICONS)],
            'name' => ['required', 'string', 'max:60'],
            'description' => ['required', 'string', 'max:150'],
            'is_active' => ['boolean'],
            'order' => ['integer', 'min:0'],
        ];
    }
}
