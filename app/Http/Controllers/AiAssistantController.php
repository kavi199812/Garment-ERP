<?php

namespace App\Http\Controllers;

use App\Http\Requests\SendAiMessageRequest;
use App\Models\AiConversation;
use App\Services\ClaudeAssistantService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\View\View;
use RuntimeException;

class AiAssistantController extends Controller
{
    public function index(Request $request, ClaudeAssistantService $assistant): View
    {
        $conversations = AiConversation::query()
            ->where('user_id', $request->user()->id)
            ->latest('updated_at')
            ->limit(50)
            ->get(['id', 'title', 'updated_at'])
            ->map(fn (AiConversation $c) => [
                'id' => $c->id,
                'title' => $c->title ?: 'New Conversation',
                'updated_at' => $c->updated_at?->diffForHumans(),
            ])
            ->values();

        $aiEnabled = $assistant->isEnabled();
        $aiConfigured = $assistant->resolvedApiKey() !== '';

        return view('ai-assistant.index', compact('conversations', 'aiEnabled', 'aiConfigured'));
    }

    public function show(Request $request, AiConversation $conversation): JsonResponse
    {
        abort_unless($conversation->user_id === $request->user()->id, 403);

        $messages = $conversation->messages()
            ->get(['id', 'role', 'content', 'created_at'])
            ->map(fn ($m) => [
                'id' => $m->id,
                'role' => $m->role,
                'content' => $m->content,
                'time' => $m->created_at?->format('H:i'),
            ]);

        return response()->json([
            'conversation' => [
                'id' => $conversation->id,
                'title' => $conversation->title ?: 'New Conversation',
            ],
            'messages' => $messages,
        ]);
    }

    public function send(
        SendAiMessageRequest $request,
        ClaudeAssistantService $assistant,
    ): JsonResponse {
        $user = $request->user();

        if (! $assistant->isEnabled()) {
            return response()->json([
                'message' => 'The AI Assistant is currently disabled by your administrator.',
            ], 503);
        }

        if ($assistant->resolvedApiKey() === '') {
            return response()->json([
                'message' => 'The AI Assistant is not configured yet. Please ask an administrator to configure the Anthropic API key in Settings.',
            ], 503);
        }

        $throttleKey = 'ai-assistant:'.$user->id;
        $maxPerMinute = $assistant->rateLimitPerMinute();

        if (RateLimiter::tooManyAttempts($throttleKey, $maxPerMinute)) {
            $seconds = RateLimiter::availableIn($throttleKey);

            return response()->json([
                'message' => "Rate limit exceeded (max {$maxPerMinute} messages/minute). Please wait {$seconds} seconds.",
            ], 429);
        }

        RateLimiter::hit($throttleKey, 60);

        $text = trim((string) $request->validated('message'));
        $conversationId = $request->validated('conversation_id');

        if ($conversationId) {
            $conversation = AiConversation::where('id', $conversationId)
                ->where('user_id', $user->id)
                ->firstOrFail();
        } else {
            $conversation = AiConversation::create([
                'user_id' => $user->id,
                'title' => Str::limit($text, 60),
            ]);
        }

        $userMessage = $conversation->messages()->create([
            'role' => 'user',
            'content' => $text,
            'created_at' => now(),
        ]);

        try {
            $result = $assistant->chat($conversation, $user);
        } catch (RuntimeException $e) {
            return response()->json([
                'message' => $e->getMessage(),
                'conversation_id' => $conversation->id,
            ], 502);
        }

        $assistantMessage = $conversation->messages()->create([
            'role' => 'assistant',
            'content' => $result['reply'],
            'created_at' => now(),
        ]);

        $conversation->touch();

        // Audit log AI interaction (metadata only — never log raw sensitive payload dumps)
        activity('ai_assistant')
            ->causedBy($user)
            ->performedOn($conversation)
            ->event('ai_query')
            ->withProperties([
                'conversation_id' => $conversation->id,
                'tools_used' => $result['tools_used'],
                'ip_address' => $request->ip(),
            ])
            ->log('AI Assistant query'.($result['tools_used'] ? ' (Tools: '.implode(', ', $result['tools_used']).')' : ''));

        return response()->json([
            'conversation' => [
                'id' => $conversation->id,
                'title' => $conversation->title ?: 'New Conversation',
                'updated_at' => 'just now',
            ],
            'user_message' => [
                'id' => $userMessage->id,
                'role' => 'user',
                'content' => $userMessage->content,
                'time' => $userMessage->created_at?->format('H:i'),
            ],
            'assistant_message' => [
                'id' => $assistantMessage->id,
                'role' => 'assistant',
                'content' => $assistantMessage->content,
                'time' => $assistantMessage->created_at?->format('H:i'),
                'tools_used' => $result['tools_used'],
            ],
        ]);
    }

    public function destroy(Request $request, AiConversation $conversation): JsonResponse
    {
        abort_unless($conversation->user_id === $request->user()->id, 403);

        $conversation->delete();

        return response()->json(['deleted' => true]);
    }
}
