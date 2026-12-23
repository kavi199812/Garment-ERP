<?php

namespace Tests\Feature;

use App\Enums\StockDirection;
use App\Enums\StockMovementType;
use App\Models\FinishedProduct;
use App\Models\RawMaterial;
use App\Models\Sale;
use App\Models\User;
use App\Services\StockService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Spatie\Activitylog\Models\Activity;
use Tests\TestCase;

class AuditLogTest extends TestCase
{
    use RefreshDatabase;

    private User $superAdmin;

    private User $manager;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);

        $this->superAdmin = User::where('email', 'admin@garment.test')->firstOrFail();
        $this->manager = User::where('email', 'manager@garment.test')->firstOrFail();
    }

    public function test_only_super_admin_or_authorized_user_can_view_audit_logs(): void
    {
        $this->actingAs($this->manager)->get(route('audit-logs.index'))->assertForbidden();

        $this->actingAs($this->superAdmin)
            ->get(route('audit-logs.index'))
            ->assertOk()
            ->assertSee('Audit &amp; Activity Logs', false);

        $this->actingAs($this->superAdmin)
            ->get(route('audit-logs.index', ['export' => 'csv']))
            ->assertOk()
            ->assertHeader('Content-Type', 'text/csv; charset=UTF-8');
    }

    public function test_model_changes_record_diffs_and_never_log_user_secrets(): void
    {
        $material = RawMaterial::create([
            'name' => 'Silk Lining', 'sku' => 'RM-SILK-1', 'unit' => 'meter', 'reorder_level' => 10,
        ]);

        $this->actingAs($this->superAdmin)
            ->put(route('raw-materials.update', $material), [
                'name' => 'Silk Lining Premium',
                'sku' => 'RM-SILK-1',
                'unit' => 'meter',
                'reorder_level' => 25,
                'is_active' => 1,
            ])
            ->assertRedirect();

        $updateLog = Activity::where('log_name', 'inventory')
            ->where('event', 'updated')
            ->latest('id')
            ->firstOrFail();

        $this->assertSame('Silk Lining', $updateLog->attribute_changes['old']['name']);
        $this->assertSame('Silk Lining Premium', $updateLog->attribute_changes['attributes']['name']);
        $this->assertNotEmpty($updateLog->properties['ip_address']);

        // Create user with password & PIN -> secrets must NEVER appear in any activity log
        $this->actingAs($this->superAdmin)
            ->post(route('users.store'), [
                'name' => 'Secret Check User',
                'email' => 'secret@garment.test',
                'password' => 'SuperSecretPwd99!',
                'password_confirmation' => 'SuperSecretPwd99!',
                'role' => User::ROLE_MANAGER,
                'is_active' => 1,
                'pin_enabled' => 1,
                'login_pin' => '7391',
            ])
            ->assertRedirect();

        $userLogsJson = Activity::where('log_name', 'users')->get()->toJson();
        $this->assertStringNotContainsString('SuperSecretPwd99!', $userLogsJson);
        $this->assertStringNotContainsString('7391', $userLogsJson);
        $this->assertStringNotContainsString('"password"', $userLogsJson);
        $this->assertStringNotContainsString('"login_pin"', $userLogsJson);
    }

    public function test_auth_events_log_password_pin_failed_and_logout(): void
    {
        $pinUser = User::factory()->create(['is_active' => true, 'pin_enabled' => true]);
        $pinUser->forceFill(['login_pin' => Hash::make('6543')])->save();
        $pinUser->assignRole(User::ROLE_MANAGER);

        // Failed PIN login
        $this->post(route('login.pin'), ['identifier' => (string) $pinUser->id, 'pin' => '1111']);
        $this->assertDatabaseHas('activity_log', ['log_name' => 'auth', 'event' => 'login_failed']);

        // Successful PIN login
        $this->post(route('login.pin'), ['identifier' => (string) $pinUser->id, 'pin' => '6543'])->assertRedirect('/dashboard');
        $this->assertDatabaseHas('activity_log', ['log_name' => 'auth', 'event' => 'login_pin', 'causer_id' => $pinUser->id]);

        // Logout
        $this->post(route('logout'));
        $this->assertDatabaseHas('activity_log', ['log_name' => 'auth', 'event' => 'logout', 'causer_id' => $pinUser->id]);

        // Password login
        $this->post(route('login'), ['email' => 'admin@garment.test', 'password' => 'password'])->assertRedirect('/dashboard');
        $this->assertDatabaseHas('activity_log', ['log_name' => 'auth', 'event' => 'login_password', 'causer_id' => $this->superAdmin->id]);
    }

    public function test_sensitive_sale_deletion_logs_invoice_details(): void
    {
        $shirt = FinishedProduct::create([
            'name' => 'Denim Jacket', 'sku' => 'FG-DJ-1', 'unit' => 'piece', 'selling_price' => 3000, 'reorder_level' => 2,
        ]);
        app(StockService::class)->recordMovement($shirt, StockMovementType::Opening, StockDirection::In, 10, 1500);

        $this->actingAs($this->superAdmin)->post(route('pos.store'), [
            'payment_method' => 'cash',
            'paid_amount' => 6000,
            'items' => [['finished_product_id' => $shirt->id, 'quantity' => 2, 'unit_price' => 3000]],
        ]);

        $sale = Sale::firstOrFail();
        $this->actingAs($this->superAdmin)->delete(route('sales.destroy', $sale))->assertRedirect();

        $this->assertDatabaseHas('activity_log', [
            'log_name' => 'sales',
            'event' => 'deleted',
            'description' => "Deleted Sale Invoice #{$sale->invoice_no} (Total: 6,000.00)",
        ]);
    }
}
