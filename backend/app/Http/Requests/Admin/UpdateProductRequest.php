<?php

namespace App\Http\Requests\Admin;

use App\Enums\ProductType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateProductRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('product'));
    }

    public function rules(): array
    {
        $product = $this->route('product');

        return [
            'slug' => ['required', 'string', 'max:80', 'alpha_dash', Rule::unique('products', 'slug')->ignore($product->id)],
            'name' => ['required', 'string', 'max:120'],
            'short_description' => ['nullable', 'string', 'max:200'],
            'description' => ['nullable', 'string', 'max:5000'],
            'product_category_id' => ['nullable', 'integer', 'exists:product_categories,id'],
            'pricing_plan_id' => ['nullable', 'integer', 'exists:pricing_plans,id'],
            'product_type' => ['required', Rule::in(ProductType::values())],
            'featured_image' => ['nullable', 'string', 'max:500'],
            'gallery' => ['nullable', 'array'],
            'gallery.*' => ['string', 'max:500'],
            'price' => ['required', 'numeric', 'min:0'],
            'sale_price' => ['nullable', 'numeric', 'min:0', 'lt:price'],
            'currency' => ['required', Rule::in(['GHS', 'USD', 'EUR', 'GBP'])],
            'is_active' => ['boolean'],
            'is_featured' => ['boolean'],
            'purchase_enabled' => ['boolean'],
            'availability_note' => ['nullable', 'string', 'max:120'],
            'order' => ['integer', 'min:0'],
            'seo' => ['nullable', 'array'],
            'seo.title' => ['nullable', 'string', 'max:70'],
            'seo.description' => ['nullable', 'string', 'max:200'],
            'seo.canonical_url' => ['nullable', 'string', 'max:255'],
            'seo.og_image' => ['nullable', 'string', 'max:500'],
            'seo.robots' => ['nullable', 'string', 'max:60'],
        ];
    }
}
