<?php

namespace App\Http\Requests\Admin;

use App\Models\NavigationItem;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreNavigationItemRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', NavigationItem::class);
    }

    public function rules(): array
    {
        return [
            'label' => ['required', 'string', 'max:60'],
            'href' => ['required', 'string', 'max:255'],
            'group' => ['required', Rule::in(['primary', 'footer'])],
            'is_active' => ['boolean'],
            'is_external' => ['boolean'],
            'open_in_new_tab' => ['boolean'],
            'order' => ['integer', 'min:0'],
        ];
    }
}
