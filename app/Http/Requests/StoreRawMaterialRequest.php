<?php

namespace App\Http\Requests;

use App\Enums\UnitOfMeasure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreRawMaterialRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('raw_materials.manage') ?? false;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'sku' => ['required', 'string', 'max:50', Rule::unique('raw_materials', 'sku')],
            'category' => ['nullable', 'string', 'max:100'],
            'color' => ['nullable', 'string', 'max:50'],
            'unit' => ['required', Rule::in(UnitOfMeasure::values())],
            'current_stock' => ['nullable', 'numeric', 'min:0', 'max:999999999.999'],
            'reorder_level' => ['required', 'numeric', 'min:0', 'max:999999999.999'],
            'opening_unit_cost' => ['nullable', 'numeric', 'min:0', 'max:999999999.9999'],
            'description' => ['nullable', 'string', 'max:2000'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'sku' => strtoupper(trim((string) $this->input('sku'))),
            'current_stock' => $this->input('current_stock') === null || $this->input('current_stock') === '' ? 0 : $this->input('current_stock'),
            'reorder_level' => $this->input('reorder_level') === null || $this->input('reorder_level') === '' ? 0 : $this->input('reorder_level'),
            'opening_unit_cost' => $this->input('opening_unit_cost') === null || $this->input('opening_unit_cost') === '' ? 0 : $this->input('opening_unit_cost'),
            'is_active' => $this->boolean('is_active', true),
        ]);
    }
}
