<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateDailyProductionRequest extends FormRequest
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
            'quantity' => ['required', 'numeric', 'gt:0', 'max:999999999.999'],
            'rejected_quantity' => ['nullable', 'numeric', 'min:0', 'max:999999999.999'],
            'supervisor_id' => ['nullable', 'integer', Rule::exists('employees', 'id')->whereNull('deleted_at')],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
