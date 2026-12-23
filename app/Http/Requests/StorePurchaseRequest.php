<?php

namespace App\Http\Requests;

use App\Enums\PaymentMethod;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorePurchaseRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('purchases.create') ?? false;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'supplier_id' => ['required', 'integer', Rule::exists('suppliers', 'id')->whereNull('deleted_at')],
            'supplier_invoice_no' => ['nullable', 'string', 'max:50'],
            'purchase_date' => ['required', 'date'],
            'due_date' => ['nullable', 'date', 'after_or_equal:purchase_date'],
            'discount' => ['nullable', 'numeric', 'min:0', 'max:9999999999.99'],
            'tax' => ['nullable', 'numeric', 'min:0', 'max:9999999999.99'],
            'shipping_cost' => ['nullable', 'numeric', 'min:0', 'max:9999999999.99'],
            'paid_amount' => ['nullable', 'numeric', 'min:0', 'max:9999999999.99'],
            'payment_method' => ['required', Rule::in(PaymentMethod::values())],
            'transaction_ref' => ['nullable', 'string', 'max:100'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.raw_material_id' => ['required', 'integer', Rule::exists('raw_materials', 'id')->whereNull('deleted_at')],
            'items.*.quantity' => ['required', 'numeric', 'gt:0', 'max:999999999.999'],
            'items.*.unit_cost' => ['required', 'numeric', 'min:0', 'max:999999999.9999'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'items.required' => 'Add at least one raw material line item.',
            'items.*.raw_material_id.required' => 'Please select a raw material for each row.',
            'items.*.quantity.gt' => 'Quantity must be greater than zero.',
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'discount' => $this->input('discount') === null || $this->input('discount') === '' ? 0 : $this->input('discount'),
            'tax' => $this->input('tax') === null || $this->input('tax') === '' ? 0 : $this->input('tax'),
            'shipping_cost' => $this->input('shipping_cost') === null || $this->input('shipping_cost') === '' ? 0 : $this->input('shipping_cost'),
            'paid_amount' => $this->input('paid_amount') === null || $this->input('paid_amount') === '' ? 0 : $this->input('paid_amount'),
            'payment_method' => $this->input('payment_method') ?: PaymentMethod::Cash->value,
        ]);
    }
}
