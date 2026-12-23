<?php

namespace App\Http\Requests;

use App\Enums\PaymentMethod;
use App\Models\FinishedProduct;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreSaleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('sales.create') ?? false;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'customer_id' => ['nullable', 'integer', Rule::exists('customers', 'id')->whereNull('deleted_at')],
            'sale_date' => ['nullable', 'date'],
            'discount' => ['nullable', 'numeric', 'min:0', 'max:9999999999.99'],
            'tax' => ['nullable', 'numeric', 'min:0', 'max:9999999999.99'],
            'paid_amount' => ['nullable', 'numeric', 'min:0', 'max:9999999999.99'],
            'payment_method' => ['required', Rule::in(PaymentMethod::values())],
            'notes' => ['nullable', 'string', 'max:2000'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.finished_product_id' => ['required', 'integer', Rule::exists('finished_products', 'id')->whereNull('deleted_at')],
            'items.*.quantity' => ['required', 'numeric', 'gt:0', 'max:999999999.999'],
            'items.*.unit_price' => ['required', 'numeric', 'min:0', 'max:9999999999.99'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'items.required' => 'Your POS cart is empty. Add at least one product.',
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'discount' => $this->input('discount') === null || $this->input('discount') === '' ? 0 : $this->input('discount'),
            'tax' => $this->input('tax') === null || $this->input('tax') === '' ? 0 : $this->input('tax'),
            'paid_amount' => $this->input('paid_amount') === null || $this->input('paid_amount') === '' ? 0 : $this->input('paid_amount'),
            'payment_method' => $this->input('payment_method') ?: PaymentMethod::Cash->value,
        ]);
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            $items = $this->input('items', []);
            if (! is_array($items) || $items === []) {
                return;
            }

            $ids = collect($items)->pluck('finished_product_id')->filter()->unique()->all();
            $products = FinishedProduct::whereIn('id', $ids)->get()->keyBy('id');

            $totals = [];
            $subtotal = 0.0;
            foreach ($items as $idx => $row) {
                $id = $row['finished_product_id'] ?? null;
                $qty = (float) ($row['quantity'] ?? 0);
                $price = (float) ($row['unit_price'] ?? 0);
                if (! $id || $qty <= 0 || ! $products->has($id)) {
                    continue;
                }

                $subtotal += round($qty * $price, 2);
                $totals[$id] = ($totals[$id] ?? 0.0) + $qty;
                $product = $products->get($id);
                $available = (float) $product->current_stock;

                if ($totals[$id] > $available) {
                    $validator->errors()->add(
                        "items.{$idx}.quantity",
                        "Quantity for {$product->name} exceeds available stock ({$available})."
                    );
                }
            }

            $grandTotal = round(max(0, $subtotal - (float) $this->input('discount', 0) + (float) $this->input('tax', 0)), 2);
            $paid = round((float) $this->input('paid_amount', 0), 2);

            if ($paid < $grandTotal && ! $this->filled('customer_id')) {
                $validator->errors()->add(
                    'customer_id',
                    'Credit or partial sales cannot be issued to Walk-in Customers. Please select or add a customer.'
                );
            }
        });
    }
}
