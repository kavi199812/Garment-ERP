<?php

namespace Tests\Feature;

use App\Models\Setting;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Spatie\Activitylog\Models\Activity;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AiSettingsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PermissionSeeder::class);
    }

    public function test_unauthorized_user_cannot_access_ai_settings(): void
    {
        $role = Role::create(['name' => 'Staff', 'guard_name' => 'web']);
        $role->givePermissionTo(['dashboard.view', 'ai_assistant.use']);

        $user = User::factory()->create();
        $user->assignRole($role);

        $this->actingAs($user)->get(route('settings.ai-assistant.edit'))->assertForbidden();
        $this->actingAs($user)->put(route('settings.ai-assistant.update'), [])->assertForbidden();
        $this->actingAs($user)->postJson(route('settings.ai-assistant.test'))->assertForbidden();
    }

    public function test_api_key_is_encrypted_in_db_never_echoed_in_html_and_never_logged(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('Super Admin');

        $secretKey = 'sk-ant-api03-supersecretvalue1234567890abcd';

        $this->actingAs($admin)
            ->put(route('settings.ai-assistant.update'), [
                'ai_enabled' => '1',
                'anthropic_api_key' => $secretKey,
                'anthropic_model_preset' => 'claude-sonnet-4-6',
                'ai_rate_limit_per_minute' => 15,
            ])
            ->assertRedirect(route('settings.ai-assistant.edit'))
            ->assertSessionHas('success');

        // Raw DB column must NOT contain plain text key
        $rawRow = DB::table('settings')->where('key', 'anthropic_api_key')->first();
        $this->assertNotNull($rawRow);
        $this->assertTrue((bool) $rawRow->is_encrypted);
        $this->assertNotSame($secretKey, $rawRow->value);
        $this->assertStringNotContainsString('supersecretvalue', $rawRow->value);

        // Model helper decrypts transparently
        $this->assertSame($secretKey, Setting::getValue('anthropic_api_key'));

        // Rendered settings page MUST NOT echo decrypted key, only masked preview
        $this->actingAs($admin)
            ->get(route('settings.ai-assistant.edit'))
            ->assertOk()
            ->assertDontSee($secretKey)
            ->assertDontSee('supersecretvalue')
            ->assertSee('sk-ant-••••••••••abcd')
            ->assertSee('Configured (Encrypted in DB)');

        // Activity log must record the update WITHOUT the API key value
        $activity = Activity::where('log_name', 'settings')
            ->where('event', 'updated')
            ->latest('id')
            ->first();

        $this->assertNotNull($activity);
        $this->assertSame('Updated AI Assistant settings', $activity->description);
        $this->assertStringNotContainsString($secretKey, json_encode($activity->properties));
        $this->assertStringNotContainsString('supersecretvalue', json_encode($activity->properties));

        // Leaving API key blank on subsequent save preserves existing encrypted key
        $this->actingAs($admin)
            ->put(route('settings.ai-assistant.update'), [
                'ai_enabled' => '1',
                'anthropic_api_key' => '',
                'anthropic_model_preset' => 'claude-haiku-4-5-20251001',
                'ai_rate_limit_per_minute' => 25,
            ])
            ->assertRedirect(route('settings.ai-assistant.edit'));

        $this->assertSame($secretKey, Setting::getValue('anthropic_api_key'));
        $this->assertSame('claude-haiku-4-5-20251001', Setting::getValue('anthropic_model'));

        // Clear key option removes saved DB key
        $this->actingAs($admin)
            ->put(route('settings.ai-assistant.update'), [
                'ai_enabled' => '1',
                'clear_api_key' => '1',
                'anthropic_model_preset' => 'claude-haiku-4-5-20251001',
                'ai_rate_limit_per_minute' => 25,
            ])
            ->assertRedirect(route('settings.ai-assistant.edit'));

        $this->assertNull(Setting::getValue('anthropic_api_key'));
    }

    public function test_disabling_ai_assistant_hides_navbar_button_and_blocks_chat_gracefully(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('Super Admin');

        Setting::setValue('ai_enabled', false, 'ai_assistant', false);

        $this->actingAs($admin)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee('Open AI Assistant');

        $this->actingAs($admin)
            ->get(route('ai-assistant.index'))
            ->assertOk()
            ->assertSee('The AI Assistant is currently disabled by your administrator.');

        $this->actingAs($admin)
            ->postJson(route('ai-assistant.send'), ['message' => 'Hello'])
            ->assertStatus(503)
            ->assertJsonPath('message', 'The AI Assistant is currently disabled by your administrator.');
    }

    public function test_ajax_test_connection_uses_saved_encrypted_key_and_model(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('Super Admin');

        Setting::setValue('anthropic_api_key', 'sk-ant-db-key-9999', 'ai_assistant', true);
        Setting::setValue('anthropic_model', 'claude-haiku-4-5-20251001', 'ai_assistant', false);

        Http::fake([
            'https://api.anthropic.com/v1/messages' => Http::response([
                'id' => 'msg_ping',
                'content' => [['type' => 'text', 'text' => 'OK']],
            ], 200),
        ]);

        $this->actingAs($admin)
            ->postJson(route('settings.ai-assistant.test'))
            ->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('model', 'claude-haiku-4-5-20251001');

        Http::assertSent(function ($request) {
            return $request->hasHeader('x-api-key', 'sk-ant-db-key-9999')
                && ($request->data()['model'] ?? null) === 'claude-haiku-4-5-20251001';
        });
    }
}
