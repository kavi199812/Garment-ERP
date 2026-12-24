<?php

namespace App\Services;

use App\Models\AiConversation;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class ClaudeAssistantService
{
    private const API_URL = 'https://api.anthropic.com/v1/messages';

    private const MAX_TOOL_ROUNDS = 5;

    public function __construct(
        private readonly AiToolService $toolService,
    ) {}

    public function isEnabled(): bool
    {
        return Setting::aiEnabled();
    }

    public function resolvedApiKey(): string
    {
        $dbKey = Setting::getValue('anthropic_api_key');

        return trim((string) ($dbKey ?: config('services.anthropic.api_key', '')));
    }

    public function resolvedModel(): string
    {
        $dbModel = Setting::getValue('anthropic_model');

        return trim((string) ($dbModel ?: config('services.anthropic.model', 'claude-sonnet-4-6')));
    }

    public function rateLimitPerMinute(): int
    {
        $limit = (int) Setting::getValue('ai_rate_limit_per_minute', 20);

        return max(1, min(120, $limit));
    }

    /**
     * Send a lightweight ping to the Anthropic Messages API using the currently saved key/model.
     *
     * @return array{ok: bool, message: string, model?: string, latency_ms?: int}
     */
    public function testConnection(): array
    {
        $apiKey = $this->resolvedApiKey();
        $model = $this->resolvedModel();

        if ($apiKey === '') {
            return [
                'ok' => false,
                'message' => 'No Anthropic API key is configured. Please save an API key first.',
            ];
        }

        $started = microtime(true);

        try {
            $response = Http::withHeaders([
                'x-api-key' => $apiKey,
                'anthropic-version' => '2023-06-01',
                'content-type' => 'application/json',
            ])
                ->timeout(20)
                ->post(self::API_URL, [
                    'model' => $model,
                    'max_tokens' => 16,
                    'messages' => [
                        ['role' => 'user', 'content' => 'Reply with OK.'],
                    ],
                ]);
        } catch (\Throwable $e) {
            return [
                'ok' => false,
                'message' => 'Connection failed: '.$e->getMessage(),
            ];
        }

        $latencyMs = (int) round((microtime(true) - $started) * 1000);

        if ($response->failed()) {
            $errMsg = $response->json('error.message') ?? 'Anthropic API returned HTTP '.$response->status().'.';

            return [
                'ok' => false,
                'message' => $errMsg,
                'model' => $model,
                'latency_ms' => $latencyMs,
            ];
        }

        return [
            'ok' => true,
            'message' => "Connected to {$model} successfully ({$latencyMs} ms).",
            'model' => $model,
            'latency_ms' => $latencyMs,
        ];
    }

    /**
     * Send conversation history + latest user message to Anthropic Claude API,
     * running the Tool Use loop until a final text answer is returned.
     *
     * @return array{reply: string, tools_used: array<int, string>}
     */
    public function chat(AiConversation $conversation, User $user): array
    {
        if (! $this->isEnabled()) {
            throw new RuntimeException('The AI Assistant is currently disabled by your administrator.');
        }

        $apiKey = $this->resolvedApiKey();
        $model = $this->resolvedModel();

        if ($apiKey === '') {
            throw new RuntimeException('The AI Assistant is not configured yet. Please ask an administrator to add an Anthropic API key in Settings > AI Assistant.');
        }

        // Load recent conversation history (last 20 messages) in true chronological order.
        // Use reorder() so the relation's default `orderBy('id')` does not override `latest('id')`.
        $rawMessages = $conversation->messages()
            ->reorder('id', 'desc')
            ->limit(20)
            ->get()
            ->reverse()
            ->values();

        // Merge any consecutive same-role messages (e.g., if a previous turn failed before saving an assistant reply)
        $messages = [];
        foreach ($rawMessages as $m) {
            $lastIndex = count($messages) - 1;
            if ($lastIndex >= 0 && $messages[$lastIndex]['role'] === $m->role) {
                $messages[$lastIndex]['content'] .= "\n\n".$m->content;
            } else {
                $messages[] = [
                    'role' => $m->role,
                    'content' => $m->content,
                ];
            }
        }

        $systemPrompt = 'You are an intelligent assistant embedded in a Garment Factory ERP system. '
            .'Today is '.today()->toDateString().'. '
            .'You fully understand English, Sinhala (සිංහල), and Singlish (Sinhala written in Latin/English letters, e.g. "Qty adu monawageda?", "Ada sales monawada?", "Mata salli denna thiyana customersla innwada?"). '
            .'Respond concisely, clearly, and naturally in the same language and style the user writes (English, Sinhala, or Singlish). '
            .'Always use the provided tools to fetch live factory data when asked about sales, stock, low stock, finished goods, production, attendance, supplier/customer dues, or profit/loss — never invent or guess numbers. '
            .'If a tool returns an Access Denied error, politely inform the user they do not have permission to view that module.';

        $tools = $this->toolService->definitions();
        $toolsUsed = [];

        for ($round = 0; $round < self::MAX_TOOL_ROUNDS; $round++) {
            $response = Http::withHeaders([
                'x-api-key' => $apiKey,
                'anthropic-version' => '2023-06-01',
                'content-type' => 'application/json',
            ])
                ->timeout(45)
                ->post(self::API_URL, [
                    'model' => $model,
                    'max_tokens' => 1024,
                    'system' => $systemPrompt,
                    'tools' => $tools,
                    'messages' => $messages,
                ]);

            if ($response->failed()) {
                $errMsg = $response->json('error.message') ?? 'Anthropic API request failed (HTTP '.$response->status().').';
                throw new RuntimeException($errMsg);
            }

            $payload = $response->json();
            $contentBlocks = $payload['content'] ?? [];
            $stopReason = $payload['stop_reason'] ?? 'end_turn';

            if ($stopReason !== 'tool_use') {
                return [
                    'reply' => $this->extractText($contentBlocks),
                    'tools_used' => array_values(array_unique($toolsUsed)),
                ];
            }

            // Normalize assistant's tool_use blocks: PHP decodes empty JSON `{}` as `[]`,
            // which must be cast back to `(object) []` so Anthropic receives a JSON object.
            $normalizedBlocks = array_map(function (array $block): array {
                if (($block['type'] ?? null) === 'tool_use' && (empty($block['input']) || ! is_array($block['input']))) {
                    $block['input'] = (object) [];
                }

                return $block;
            }, $contentBlocks);

            // Append assistant's tool_use turn
            $messages[] = [
                'role' => 'assistant',
                'content' => $normalizedBlocks,
            ];

            // Execute each requested tool as the authenticated user
            $toolResults = [];
            foreach ($contentBlocks as $block) {
                if (($block['type'] ?? null) !== 'tool_use') {
                    continue;
                }

                $toolName = (string) ($block['name'] ?? '');
                $toolInput = is_array($block['input'] ?? null) ? $block['input'] : [];
                $toolsUsed[] = $toolName;

                $result = $this->toolService->execute($toolName, $toolInput, $user);

                $toolResults[] = [
                    'type' => 'tool_result',
                    'tool_use_id' => $block['id'],
                    'content' => json_encode($result, JSON_UNESCAPED_UNICODE),
                ];
            }

            $messages[] = [
                'role' => 'user',
                'content' => $toolResults,
            ];
        }

        return [
            'reply' => 'I reached the maximum number of data lookups for this request. Please try asking a more specific question.',
            'tools_used' => array_values(array_unique($toolsUsed)),
        ];
    }

    /** @param array<int, array<string, mixed>> $blocks */
    private function extractText(array $blocks): string
    {
        $parts = [];
        foreach ($blocks as $block) {
            if (($block['type'] ?? null) === 'text' && isset($block['text'])) {
                $parts[] = $block['text'];
            }
        }

        return trim(implode("\n\n", $parts)) ?: 'No response generated.';
    }
}
