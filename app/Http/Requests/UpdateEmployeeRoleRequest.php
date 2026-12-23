<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateEmployeeRoleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('employee_roles.manage') ?? false;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $role = $this->route('employee_role');

        return [
            'name' => ['required', 'string', 'max:100', Rule::unique('employee_roles', 'name')->ignore($role?->id)],
            'default_salary' => ['required', 'numeric', 'min:0', 'max:999999999.99'],
            'apply_to_employees' => ['nullable', Rule::in(['new_only', 'next_month', 'this_month'])],
            'description' => ['nullable', 'string', 'max:255'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'is_active' => $this->boolean('is_active'),
        ]);
    }
}
