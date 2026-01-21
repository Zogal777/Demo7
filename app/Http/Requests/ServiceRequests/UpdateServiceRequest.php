<?php

namespace App\Http\Requests\ServiceRequests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateServiceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'item_name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],

            'service_group_id' => ['nullable', 'integer', 'exists:service_groups,id'],
            'new_group_name' => ['nullable', 'string', 'max:255'],

            'pricing_type' => ['required', Rule::in(['piece','kg'])],

            // conditional validation for kilogram pricing
            'price_per_kg' => ['nullable','numeric','min:0', function ($attribute, $value, $fail) {
                if ($this->input('pricing_type') === 'kg' && ($value === null || $value < 0)) {
                    $fail('Price per kg is required for kilogram pricing.');
                }
            }],
            'weight_g' => ['nullable','integer','min:0', function ($attribute, $value, $fail) {
                if ($this->input('pricing_type') === 'kg' && ($value === null || $value <= 0)) {
                    $fail('Weight is required for kilogram pricing.');
                }
            }],

            'price' => ['required','numeric','min:0'], // финальная цена всегда обязательна
        ];
    }
}
