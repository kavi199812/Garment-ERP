<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SyncBiometricAttendanceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // Protected by VerifyBiometricApiToken middleware
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'logs' => ['required', 'array', 'min:1'],
            'logs.*.biometric_id' => ['required', 'string', 'max:50'],
            'logs.*.timestamp' => ['required', 'date'],
        ];
    }

    protected function prepareForValidation(): void
    {
        // Support both `{ "logs": [...] }` and a raw JSON array `[ { "biometric_id": ... } ]`.
        if (! $this->has('logs') && array_is_list($this->all())) {
            $this->merge(['logs' => $this->all()]);
        }
    }
}
