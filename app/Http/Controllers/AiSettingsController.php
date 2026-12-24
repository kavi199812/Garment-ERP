<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateAiSettingsRequest;
use App\Models\Setting;
use App\Services\ClaudeAssistantService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class AiSettingsController extends Controller
{
    /** @var array<string, string> */
    public const PRESET_MODELS = [
        'claude-3-5-sonnet-latest' => 'Claude 3.5 Sonnet (Latest — Recommended)',
        'claude-3-5-haiku-latest' => 'Claude 3.5 Haiku (Fast & Cost-Effective)',
        'claude-3-7-sonnet-latest' => 'Claude 3.7 Sonnet (Advanced Reasoning)',
        'claude-sonnet-4-20250514' => 'Claude Sonnet 4',
    ];

    public function edit(ClaudeAssistantService $assistant): View
    {
        $dbKey = Setting::getValue('anthropic_api_key');
        $envKey = trim((string) config('services.anthropic.api_key', ''));

        $hasDbKey = is_string($dbKey) && $dbKey !== '';
        $hasEnvFallback = ! $hasDbKey && $envKey !== '';

        // Strictly masked preview only — never pass the raw key to the Blade view
        $maskedPreview = $hasDbKey
            ? Setting::maskSecret($dbKey)
            : ($hasEnvFallback ? Setting::maskSecret($envKey) : null);

        $currentModel = $assistant->resolvedModel();
        $isCustomModel = ! array_key_exists($currentModel, self::PRESET_MODELS);

        return view('settings.ai-assistant', [
            'aiEnabled' => $assistant->isEnabled(),
            'hasDbKey' => $hasDbKey,
            'hasEnvFallback' => $hasEnvFallback,
            'maskedPreview' => $maskedPreview,
            'presetModels' => self::PRESET_MODELS,
            'currentModel' => $currentModel,
            'isCustomModel' => $isCustomModel,
            'rateLimitPerMinute' => $assistant->rateLimitPerMinute(),
        ]);
    }

    public function update(UpdateAiSettingsRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $aiEnabled = $request->boolean('ai_enabled');
        $clearKey = $request->boolean('clear_api_key');
        $newKey = trim((string) ($validated['anthropic_api_key'] ?? ''));

        $model = $validated['anthropic_model_preset'] === 'custom'
            ? trim((string) $validated['anthropic_model_custom'])
            : $validated['anthropic_model_preset'];

        $rateLimit = (int) $validated['ai_rate_limit_per_minute'];

        Setting::setValue('ai_enabled', $aiEnabled, 'ai_assistant', false);
        Setting::setValue('anthropic_model', $model, 'ai_assistant', false);
        Setting::setValue('ai_rate_limit_per_minute', $rateLimit, 'ai_assistant', false);

        $apiKeyChanged = false;
        if ($clearKey) {
            Setting::setValue('anthropic_api_key', null, 'ai_assistant', true);
            $apiKeyChanged = true;
        } elseif ($newKey !== '') {
            Setting::setValue('anthropic_api_key', $newKey, 'ai_assistant', true);
            $apiKeyChanged = true;
        }

        // Log settings update without ever recording the actual API key value
        activity('settings')
            ->causedBy($request->user())
            ->event('updated')
            ->withProperties([
                'group' => 'ai_assistant',
                'ai_enabled' => $aiEnabled,
                'model' => $model,
                'rate_limit_per_minute' => $rateLimit,
                'api_key_updated' => $apiKeyChanged && ! $clearKey,
                'api_key_cleared' => $clearKey,
                'ip_address' => $request->ip(),
            ])
            ->log('Updated AI Assistant settings');

        return redirect()
            ->route('settings.ai-assistant.edit')
            ->with('success', 'AI Assistant settings saved successfully.');
    }

    public function testConnection(ClaudeAssistantService $assistant): JsonResponse
    {
        $result = $assistant->testConnection();

        return response()->json($result, $result['ok'] ? 200 : 422);
    }
}
