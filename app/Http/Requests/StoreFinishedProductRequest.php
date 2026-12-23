<?php

namespace App\Http\Requests;

use App\Enums\UnitOfMeasure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreFinishedProductRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('finished_products.manage') ?? false;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'sku' => ['required', 'string', 'max:50', Rule::unique('finished_products', 'sku')],
            'barcode' => ['nullable', 'string', 'max:64', Rule::unique('finished_products', 'barcode')],
            'category' => ['nullable', 'string', 'max:100'],
            'size' => ['nullable', 'string', 'max:20'],
            'color' => ['nullable', 'string', 'max:50'],
            'unit' => ['required', Rule::in(UnitOfMeasure::values())],
            'current_stock' => ['nullable', 'numeric', 'min:0', 'max:999999999.999'],
            'reorder_level' => ['required', 'numeric', 'min:0', 'max:999999999.999'],
            'cost_price' => ['nullable', 'numeric', 'min:0', 'max:999999999.9999'],
            'selling_price' => ['required', 'numeric', 'min:0', 'max:9999999999.99'],
            'description' => ['nullable', 'string', 'max:2000'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'sku' => strtoupper(trim((string) $this->input('sku'))),
            'barcode' => $this->filled('barcode') ? trim((string) $this->input('barcode')) : null,
            'current_stock' => $this->input('current_stock') === null || $this->input('current_stock') === '' ? 0 : $this->input('current_stock'),
            'reorder_level' => $this->input('reorder_level') === null || $this->input('reorder_level') === '' ? 0 : $this->input('reorder_level'),
            'cost_price' => $this->input('cost_price') === null || $this->input('cost_price') === '' ? 0 : $this->input('cost_price'),
            'is_active' => $this->boolean('is_active', true),
        ]);
    }
}
