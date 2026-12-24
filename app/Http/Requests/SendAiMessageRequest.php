<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SendAiMessageRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('ai_assistant.use') ?? false;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'conversation_id' => ['nullable', 'integer'],
            'message' => ['required', 'string', 'min:1', 'max:4000'],
        ];
    }
}
