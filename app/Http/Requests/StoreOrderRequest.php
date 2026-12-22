<?php

namespace App\Http\Requests;

use App\Models\Customer;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreOrderRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        if (is_string($this->email)) {
            $this->merge(['email' => mb_strtolower(trim($this->email))]);
        }
    }

    public function rules(): array
    {
        return [
            'email' => ['required', 'email', 'max:255'],
            // The name is only needed the first time we see this email.
            'name' => [
                Rule::requiredIf(fn () => ! Customer::where('email', $this->email)->exists()),
                'nullable', 'string', 'max:255',
            ],
            'items' => ['required', 'array', 'min:1', 'max:100'],
            'items.*.product_id' => ['required', 'integer', 'exists:products,id'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:10000'],
            'amount_paid' => ['nullable', 'numeric', 'decimal:0,2', 'min:0', 'max:9999999'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'This is a new customer, so a name is needed.',
            'items.required' => 'Add at least one product.',
        ];
    }
}
