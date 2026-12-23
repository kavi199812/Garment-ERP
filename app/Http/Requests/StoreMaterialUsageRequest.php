<?php

namespace App\Http\Requests;

use App\Models\RawMaterial;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreMaterialUsageRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('material_usage.create') ?? false;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'usage_date' => ['required', 'date'],
            'issued_to' => ['nullable', 'integer', Rule::exists('employees', 'id')->whereNull('deleted_at')],
            'items' => ['required', 'array', 'min:1'],
            'items.*.raw_material_id' => ['required', 'integer', Rule::exists('raw_materials', 'id')->whereNull('deleted_at')],
            'items.*.quantity' => ['required', 'numeric', 'gt:0', 'max:999999999.999'],
            'items.*.purpose' => ['nullable', 'string', 'max:255'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'items.required' => 'Add at least one raw material row.',
            'items.*.raw_material_id.required' => 'Select a raw material for every row.',
            'items.*.quantity.gt' => 'Quantity used must be greater than zero.',
        ];
    }

    /**
     * Strictly validate that total requested quantity per raw material does not exceed current_stock.
     */
    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            $items = $this->input('items', []);
            if (! is_array($items) || $items === []) {
                return;
            }

            $ids = collect($items)->pluck('raw_material_id')->filter()->unique()->all();
            $materials = RawMaterial::whereIn('id', $ids)->get()->keyBy('id');

            $totalsByMaterial = [];
            foreach ($items as $index => $row) {
                $id = $row['raw_material_id'] ?? null;
                $qty = (float) ($row['quantity'] ?? 0);
                if (! $id || $qty <= 0 || ! $materials->has($id)) {
                    continue;
                }

                $totalsByMaterial[$id] = ($totalsByMaterial[$id] ?? 0.0) + $qty;
                $material = $materials->get($id);
                $available = (float) $material->current_stock;

                if ($totalsByMaterial[$id] > $available) {
                    $validator->errors()->add(
                        "items.{$index}.quantity",
                        "Quantity for {$material->name} exceeds available stock ({$available} {$material->unit->value})."
                    );
                }
            }
        });
    }
}
