<?php

namespace App\Http\Requests;

use App\Enums\UnitOfMeasure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateRawMaterialRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('raw_materials.manage') ?? false;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $rawMaterial = $this->route('raw_material');

        return [
            'name' => ['required', 'string', 'max:255'],
            'sku' => ['required', 'string', 'max:50', Rule::unique('raw_materials', 'sku')->ignore($rawMaterial?->id)],
            'category' => ['nullable', 'string', 'max:100'],
            'color' => ['nullable', 'string', 'max:50'],
            'unit' => ['required', Rule::in(UnitOfMeasure::values())],
            'reorder_level' => ['required', 'numeric', 'min:0', 'max:999999999.999'],
            'description' => ['nullable', 'string', 'max:2000'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'sku' => strtoupper(trim((string) $this->input('sku'))),
            'reorder_level' => $this->input('reorder_level') === null || $this->input('reorder_level') === '' ? 0 : $this->input('reorder_level'),
            'is_active' => $this->boolean('is_active'),
        ]);
    }
}
