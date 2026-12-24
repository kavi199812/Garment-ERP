<?php

namespace Tests\Feature;

use App\Models\AiConversation;
use App\Models\Customer;
use App\Models\RawMaterial;
use App\Models\Sale;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\RateLimiter;
use Spatie\Activitylog\Models\Activity;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AiAssistantTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PermissionSeeder::class);
        config()->set('services.anthropic.api_key', 'test-anthropic-key');
        config()->set('services.anthropic.model', 'claude-3-5-sonnet-latest');
    }

    public function test_unauthorized_user_cannot_access_ai_assistant_or_see_navbar_button(): void
    {
        $role = Role::create(['name' => 'Basic Staff', 'guard_name' => 'web']);
        $role->givePermissionTo(['dashboard.view']);

        $user = User::factory()->create();
        $user->assignRole($role);

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee('Open AI Assistant');

        $this->actingAs($user)
            ->get(route('ai-assistant.index'))
            ->assertForbidden();

        $this->actingAs($user)
            ->postJson(route('ai-assistant.send'), ['message' => 'Hello'])
            ->assertForbidden();
    }

    public function test_super_admin_sees_navbar_button_and_can_open_ai_assistant(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('Super Admin');

        $this->actingAs($admin)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Open AI Assistant')
            ->assertSee(route('ai-assistant.index'));

        $this->actingAs($admin)
            ->get(route('ai-assistant.index'))
            ->assertOk()
            ->assertSee('Garment ERP AI Assistant');
    }

    public function test_claude_tool_calling_loop_executes_read_only_tool_and_logs_activity(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('Super Admin');

        $customer = Customer::create(['name' => 'Colombo Retail', 'phone' => '0771234567']);
        Sale::create([
            'customer_id' => $customer->id,
            'invoice_no' => 'INV-2026-0001',
            'sale_date' => now()->toDateString(),
            'subtotal' => 15000,
            'discount' => 0,
            'tax' => 0,
            'total_amount' => 15000,
            'paid_amount' => 10000,
            'change_amount' => 0,
            'payment_method' => 'cash',
            'payment_status' => 'partial',
            'created_by' => $admin->id,
        ]);

        Http::fake([
            'https://api.anthropic.com/v1/messages' => Http::sequence()
                ->push([
                    'id' => 'msg_1',
                    'stop_reason' => 'tool_use',
                    'content' => [
                        [
                            'type' => 'tool_use',
                            'id' => 'toolu_sales_1',
                            'name' => 'get_sales_summary',
                            'input' => [
                                'start_date' => now()->toDateString(),
                                'end_date' => now()->toDateString(),
                            ],
                        ],
                    ],
                ], 200)
                ->push([
                    'id' => 'msg_2',
                    'stop_reason' => 'end_turn',
                    'content' => [
                        [
                            'type' => 'text',
                            'text' => 'Today you have 1 invoice totaling LKR 15,000.00 (Paid: 10,000.00, Due: 5,000.00).',
                        ],
                    ],
                ], 200),
        ]);

        $response = $this->actingAs($admin)
            ->postJson(route('ai-assistant.send'), [
                'message' => "Today's sales?",
            ]);

        $response->assertOk()
            ->assertJsonPath('assistant_message.content', 'Today you have 1 invoice totaling LKR 15,000.00 (Paid: 10,000.00, Due: 5,000.00).')
            ->assertJsonPath('assistant_message.tools_used', ['get_sales_summary']);

        $conversationId = $response->json('conversation.id');
        $this->assertDatabaseHas('ai_conversations', ['id' => $conversationId, 'user_id' => $admin->id]);
        $this->assertDatabaseCount('ai_messages', 2);

        $activity = Activity::where('log_name', 'ai_assistant')
            ->where('event', 'ai_query')
            ->latest('id')
            ->first();

        $this->assertNotNull($activity);
        $this->assertSame($admin->id, $activity->causer_id);
        $this->assertSame(['get_sales_summary'], $activity->properties['tools_used']);

        // Verify tool_result sent back to Claude contained real live figures
        Http::assertSentCount(2);
        Http::assertSent(function ($request) {
            $body = $request->data();
            $lastMessage = end($body['messages']);
            if (($lastMessage['role'] ?? null) !== 'user' || ! is_array($lastMessage['content'])) {
                return false;
            }
            $toolResult = $lastMessage['content'][0]['content'] ?? '';

            return str_contains($toolResult, '"invoice_count":1') && str_contains($toolResult, '"total_sales":15000');
        });
    }

    public function test_tool_enforces_rbac_and_returns_access_denied_when_user_lacks_module_permission(): void
    {
        $role = Role::create(['name' => 'Store Clerk', 'guard_name' => 'web']);
        $role->givePermissionTo(['ai_assistant.use', 'raw_materials.view']);

        $clerk = User::factory()->create();
        $clerk->assignRole($role);

        $material = new RawMaterial;
        $material->forceFill([
            'name' => 'Cotton Fabric',
            'sku' => 'RM-COT-01',
            'unit' => 'meter',
            'current_stock' => 5,
            'reorder_level' => 20,
        ])->save();

        Http::fake([
            'https://api.anthropic.com/v1/messages' => Http::sequence()
                ->push([
                    'id' => 'msg_1',
                    'stop_reason' => 'tool_use',
                    'content' => [
                        [
                            'type' => 'tool_use',
                            'id' => 'toolu_pl_1',
                            'name' => 'get_profit_and_loss',
                            'input' => [
                                'start_date' => now()->startOfMonth()->toDateString(),
                                'end_date' => now()->toDateString(),
                            ],
                        ],
                    ],
                ], 200)
                ->push([
                    'id' => 'msg_2',
                    'stop_reason' => 'end_turn',
                    'content' => [
                        [
                            'type' => 'text',
                            'text' => 'Sorry, you do not have permission to view Profit & Loss data.',
                        ],
                    ],
                ], 200),
        ]);

        $this->actingAs($clerk)
            ->postJson(route('ai-assistant.send'), [
                'message' => 'Show me profit and loss for this month',
            ])
            ->assertOk()
            ->assertJsonPath('assistant_message.content', 'Sorry, you do not have permission to view Profit & Loss data.');

        Http::assertSent(function ($request) {
            $body = $request->data();
            $lastMessage = end($body['messages']);
            if (($lastMessage['role'] ?? null) !== 'user' || ! is_array($lastMessage['content'])) {
                return false;
            }
            $toolResult = $lastMessage['content'][0]['content'] ?? '';

            return str_contains($toolResult, 'Access Denied') && ! str_contains($toolResult, 'net_profit');
        });
    }

    public function test_users_cannot_view_or_delete_another_users_conversation(): void
    {
        $owner = User::factory()->create();
        $owner->assignRole('Super Admin');

        $other = User::factory()->create();
        $other->assignRole('Super Admin');

        $conversation = AiConversation::create([
            'user_id' => $owner->id,
            'title' => 'Private Chat',
        ]);

        $this->actingAs($other)
            ->getJson(route('ai-assistant.conversations.show', $conversation))
            ->assertForbidden();

        $this->actingAs($other)
            ->deleteJson(route('ai-assistant.conversations.destroy', $conversation))
            ->assertForbidden();

        $this->actingAs($owner)
            ->deleteJson(route('ai-assistant.conversations.destroy', $conversation))
            ->assertOk()
            ->assertJson(['deleted' => true]);

        $this->assertDatabaseMissing('ai_conversations', ['id' => $conversation->id]);
    }

    public function test_rate_limiter_blocks_after_20_messages_per_minute(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('Super Admin');

        $key = 'ai-assistant:'.$admin->id;
        RateLimiter::clear($key);
        for ($i = 0; $i < 20; $i++) {
            RateLimiter::hit($key, 60);
        }

        $this->actingAs($admin)
            ->postJson(route('ai-assistant.send'), ['message' => 'Hello'])
            ->assertStatus(429);

        RateLimiter::clear($key);
    }

    public function test_multi_turn_conversation_sends_messages_in_chronological_order(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('Super Admin');

        $conversation = AiConversation::create([
            'user_id' => $admin->id,
            'title' => 'Ada sales monawada?',
        ]);

        $conversation->messages()->create(['role' => 'user', 'content' => 'Ada sales monawada?', 'created_at' => now()->subMinutes(2)]);
        $conversation->messages()->create(['role' => 'assistant', 'content' => 'Today sales are Rs. 0.00.', 'created_at' => now()->subMinute()]);

        Http::fake([
            'https://api.anthropic.com/v1/messages' => Http::response([
                'id' => 'msg_turn_2',
                'stop_reason' => 'end_turn',
                'content' => [
                    ['type' => 'text', 'text' => 'Here are the customers with dues.'],
                ],
            ], 200),
        ]);

        $this->actingAs($admin)
            ->postJson(route('ai-assistant.send'), [
                'conversation_id' => $conversation->id,
                'message' => 'Mata salli denna thiyana customersla innwada?',
            ])
            ->assertOk()
            ->assertJsonPath('assistant_message.content', 'Here are the customers with dues.');

        Http::assertSent(function ($request) {
            $msgs = $request->data()['messages'] ?? [];

            return count($msgs) === 3
                && $msgs[0]['role'] === 'user'
                && $msgs[0]['content'] === 'Ada sales monawada?'
                && $msgs[1]['role'] === 'assistant'
                && $msgs[2]['role'] === 'user'
                && $msgs[2]['content'] === 'Mata salli denna thiyana customersla innwada?';
        });
    }

    public function test_zero_argument_tool_encodes_empty_input_as_json_object_not_array(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('Super Admin');

        $material = new RawMaterial;
        $material->forceFill([
            'name' => 'Thread Cone',
            'sku' => 'RM-THR-01',
            'unit' => 'piece',
            'current_stock' => 2,
            'reorder_level' => 10,
        ])->save();

        Http::fake([
            'https://api.anthropic.com/v1/messages' => Http::sequence()
                ->push([
                    'id' => 'msg_low_1',
                    'stop_reason' => 'tool_use',
                    'content' => [
                        [
                            'type' => 'tool_use',
                            'id' => 'toolu_low_1',
                            'name' => 'get_low_stock_materials',
                            'input' => [],
                        ],
                    ],
                ], 200)
                ->push([
                    'id' => 'msg_low_2',
                    'stop_reason' => 'end_turn',
                    'content' => [
                        ['type' => 'text', 'text' => 'Thread Cone low stock eke thiyanawa (2 pcs).'],
                    ],
                ], 200),
        ]);

        $this->actingAs($admin)
            ->postJson(route('ai-assistant.send'), [
                'message' => 'Qty adu monawageda?',
            ])
            ->assertOk()
            ->assertJsonPath('assistant_message.content', 'Thread Cone low stock eke thiyanawa (2 pcs).');

        Http::assertSent(function ($request) {
            // Raw JSON body on the 2nd request must contain `"input":{}` (object), NOT `"input":[]` (array)
            return str_contains($request->body(), '"tool_use"')
                && str_contains($request->body(), '"input":{}')
                && ! str_contains($request->body(), '"input":[]');
        });
    }
}
