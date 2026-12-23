<?php

namespace App\Http\Requests;

use App\Enums\PaymentMethod;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreSalaryAdvanceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('advances.manage') ?? false;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'employee_id' => ['required', 'integer', Rule::exists('employees', 'id')->whereNull('deleted_at')],
            'advance_date' => ['required', 'date'],
            'amount' => ['required', 'numeric', 'gt:0', 'max:999999999.99'],
            'payment_method' => ['nullable', Rule::in(PaymentMethod::values())],
            'reason' => ['nullable', 'string', 'max:255'],
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'payment_method' => $this->input('payment_method') ?: PaymentMethod::Cash->value,
        ]);
    }
}
