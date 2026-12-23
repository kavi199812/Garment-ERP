<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class StoreUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('users.manage') ?? false;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', Rule::unique('users', 'email')],
            'phone' => ['nullable', 'string', 'max:30'],
            'password' => ['required', 'confirmed', Password::defaults()],
            'role' => ['required', 'string', Rule::exists('roles', 'name')],
            'is_active' => ['sometimes', 'boolean'],
            'pin_enabled' => ['sometimes', 'boolean'],
            'login_pin' => ['nullable', 'required_if:pin_enabled,1', 'digits_between:4,6'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'login_pin.required_if' => 'Enter a 4 to 6 digit numeric PIN when PIN Login is enabled.',
            'login_pin.digits_between' => 'Login PIN must be 4 to 6 numeric digits.',
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'is_active' => $this->boolean('is_active', true),
            'pin_enabled' => $this->boolean('pin_enabled'),
            'login_pin' => $this->filled('login_pin') ? trim((string) $this->input('login_pin')) : null,
        ]);
    }
}
