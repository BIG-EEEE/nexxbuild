<?php

namespace App\Http\Requests\Admin;

use App\Models\PricingFeature;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorePricingFeatureRequest extends FormRequest
{
    /**
     * A fixed, safe set of lucide-react icon names — chosen for meaning
     * (what a pricing feature might actually be), not decoration. Same
     * "content editable, design system controlled" pattern as
     * StoreTrustItemRequest::ICONS (M7 §15).
     */
    public const ICONS = [
        'Globe', 'ShoppingCart', 'Sparkles', 'Code2', 'Search', 'ShieldCheck',
        'Gauge', 'Smartphone', 'Database', 'Bot', 'Palette', 'CheckCircle2',
        'Layers', 'Users', 'MessageSquare', 'Wrench', 'Clock', 'RefreshCw',
        'Headphones', 'FileText',
    ];

    public function authorize(): bool
    {
        return $this->user()->can('create', PricingFeature::class);
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:80'],
            'description' => ['nullable', 'string', 'max:200'],
            'icon' => ['nullable', Rule::in(self::ICONS)],
            'group' => ['nullable', 'string', 'max:60'],
            'order' => ['integer', 'min:0'],
        ];
    }
}
