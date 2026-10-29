<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Only ever the inputs a customer legitimately controls — their own
 * contact details. No price, total, currency, product, or quantity field
 * exists here on purpose (M11 §30): the cart in session decides what's
 * being bought, and every price is always computed server-side from the
 * current Product records in CheckoutController.
 */
class StoreCheckoutRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'customer_name' => ['required', 'string', 'max:120'],
            'customer_email' => ['required', 'email', 'max:255'],
            'customer_phone' => ['nullable', 'string', 'max:30'],
        ];
    }
}
