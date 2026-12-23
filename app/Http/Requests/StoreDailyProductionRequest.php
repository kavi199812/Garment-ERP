<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreDailyProductionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('production.create') ?? false;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'production_date' => ['required', 'date'],
            'supervisor_id' => ['nullable', 'integer', Rule::exists('employees', 'id')->whereNull('deleted_at')],
            'items' => ['required', 'array', 'min:1'],
            'items.*.finished_product_id' => ['required', 'integer', Rule::exists('finished_products', 'id')->whereNull('deleted_at')],
            'items.*.quantity' => ['required', 'numeric', 'gt:0', 'max:999999999.999'],
            'items.*.rejected_quantity' => ['nullable', 'numeric', 'min:0', 'max:999999999.999'],
            'items.*.notes' => ['nullable', 'string', 'max:1000'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'items.required' => 'Add at least one finished product row.',
            'items.*.finished_product_id.required' => 'Select a finished product for every row.',
            'items.*.quantity.gt' => 'Produced quantity must be greater than zero.',
        ];
    }
}
