<?php

namespace App\Http\Requests;

use App\Enums\PaymentMethod;
use App\Models\Purchase;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreSupplierPaymentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('supplier_payments.manage') ?? false;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        /** @var Purchase|null $purchase */
        $purchase = $this->route('purchase');
        $maxDue = $purchase ? max(0, round((float) $purchase->total_amount - (float) $purchase->paid_amount, 2)) : 9999999999.99;

        return [
            'payment_date' => ['required', 'date'],
            'amount' => ['required', 'numeric', 'gt:0', 'lte:'.$maxDue],
            'payment_method' => ['required', Rule::in(PaymentMethod::values())],
            'transaction_ref' => ['nullable', 'string', 'max:100'],
            'notes' => ['nullable', 'string', 'max:1000'],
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
