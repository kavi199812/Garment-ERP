<?php

namespace App\Http\Requests;

use App\Enums\EmployeeStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateEmployeeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('employees.manage') ?? false;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $employee = $this->route('employee');

        return [
            'employee_code' => ['required', 'string', 'max:30', Rule::unique('employees', 'employee_code')->ignore($employee?->id)],
            'biometric_id' => ['required', 'string', 'max:50', Rule::unique('employees', 'biometric_id')->ignore($employee?->id)],
            'employee_role_id' => ['required', 'integer', Rule::exists('employee_roles', 'id')],
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30'],
            'national_id' => ['nullable', 'string', 'max:30', Rule::unique('employees', 'national_id')->ignore($employee?->id)],
            'address' => ['nullable', 'string', 'max:1000'],
            'joining_date' => ['required', 'date'],
            'basic_salary' => ['required', 'numeric', 'min:0', 'max:999999999.99'],
            'rate_apply_mode' => ['nullable', Rule::in(['next_month', 'immediate'])],
            'status' => ['required', Rule::in(EmployeeStatus::values())],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'biometric_id' => trim((string) $this->input('biometric_id')),
            'national_id' => $this->filled('national_id') ? trim((string) $this->input('national_id')) : null,
            'employee_code' => strtoupper(trim((string) $this->input('employee_code'))),
        ]);
    }
}
