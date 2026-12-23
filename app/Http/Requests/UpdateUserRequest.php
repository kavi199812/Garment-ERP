<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class UpdateUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('users.manage') ?? false;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $targetUser = $this->route('user');
        $needsPin = $this->boolean('pin_enabled') && empty($targetUser?->login_pin);

        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', Rule::unique('users', 'email')->ignore($targetUser?->id)],
            'phone' => ['nullable', 'string', 'max:30'],
            'password' => ['nullable', 'confirmed', Password::defaults()],
            'role' => ['required', 'string', Rule::exists('roles', 'name')],
            'is_active' => ['sometimes', 'boolean'],
            'pin_enabled' => ['sometimes', 'boolean'],
            'login_pin' => [$needsPin ? 'required' : 'nullable', 'digits_between:4,6'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'login_pin.required' => 'Enter a 4 to 6 digit numeric PIN to enable PIN Login for this user.',
            'login_pin.digits_between' => 'Login PIN must be 4 to 6 numeric digits.',
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'is_active' => $this->boolean('is_active'),
            'pin_enabled' => $this->boolean('pin_enabled'),
            'login_pin' => $this->filled('login_pin') ? trim((string) $this->input('login_pin')) : null,
        ]);
    }
}
