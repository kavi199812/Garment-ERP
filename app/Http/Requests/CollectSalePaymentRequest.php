<?php

namespace App\Http\Requests;

use App\Enums\PaymentMethod;
use App\Models\Sale;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CollectSalePaymentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('sales.collect_payment') ?? false;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        /** @var Sale|null $sale */
        $sale = $this->route('sale');
        $maxDue = $sale ? max(0, round((float) $sale->total_amount - (float) $sale->paid_amount, 2)) : 9999999999.99;

        return [
            'amount' => ['required', 'numeric', 'gt:0', 'lte:'.$maxDue],
            'payment_method' => ['required', Rule::in(PaymentMethod::values())],
            'notes' => ['nullable', 'string', 'max:500'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'amount.lte' => 'Payment amount cannot exceed the remaining due balance on this invoice.',
        ];
    }
}
