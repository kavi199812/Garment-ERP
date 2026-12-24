<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateAiSettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('settings.manage') ?? false;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'ai_enabled' => ['nullable', 'boolean'],
            'anthropic_api_key' => ['nullable', 'string', 'max:300'],
            'clear_api_key' => ['nullable', 'boolean'],
            'anthropic_model_preset' => ['required', 'string', 'max:120'],
            'anthropic_model_custom' => ['nullable', 'string', 'max:120', 'required_if:anthropic_model_preset,custom'],
            'ai_rate_limit_per_minute' => ['required', 'integer', 'min:1', 'max:120'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'anthropic_model_custom.required_if' => 'Please enter a custom Claude model ID when "Custom Model" is selected.',
        ];
    }
}
