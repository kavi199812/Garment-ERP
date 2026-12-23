<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class RbacAndPinLoginTest extends TestCase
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

    public function test_super_admin_can_create_custom_role_and_user_with_hashed_pin(): void
    {
        // Create custom Cashier role via checkbox matrix
        $this->actingAs($this->superAdmin)
            ->post(route('roles.store'), [
                'name' => 'Cashier',
                'permissions' => ['dashboard.view', 'pos.access', 'sales.view', 'sales.create'],
            ])
            ->assertRedirect(route('roles.index'));

        $this->assertDatabaseHas('roles', ['name' => 'Cashier']);

        // Create user assigned to Cashier with PIN enabled
        $this->actingAs($this->superAdmin)
            ->post(route('users.store'), [
                'name' => 'Ayesha POS',
                'email' => 'cashier@garment.test',
                'password' => 'SecretPass123!',
                'password_confirmation' => 'SecretPass123!',
                'role' => 'Cashier',
                'is_active' => 1,
                'pin_enabled' => 1,
                'login_pin' => '4829',
            ])
            ->assertRedirect(route('users.index'));

        $cashier = User::where('email', 'cashier@garment.test')->firstOrFail();
        $this->assertTrue($cashier->pin_enabled);
        $this->assertNotSame('4829', $cashier->login_pin);
        $this->assertTrue(Hash::check('4829', $cashier->login_pin));

        // Dynamic permission enforcement for Cashier
        $this->actingAs($cashier)->get(route('dashboard'))->assertOk()->assertDontSee('Est. Net Profit');
        $this->actingAs($cashier)->get(route('pos.create'))->assertOk();
        $this->actingAs($cashier)->get(route('sales.index'))->assertOk();
        $this->actingAs($cashier)->get(route('purchases.index'))->assertForbidden();
        $this->actingAs($cashier)->get(route('payrolls.index'))->assertForbidden();
        $this->actingAs($cashier)->get(route('reports.profit-loss'))->assertForbidden();
        $this->actingAs($cashier)->get(route('users.index'))->assertForbidden();
        $this->actingAs($cashier)->get(route('roles.index'))->assertForbidden();
    }

    public function test_quick_pin_login_succeeds_for_enabled_user_and_enforces_rate_limit(): void
    {
        $cashier = User::factory()->create([
            'name' => 'Counter Staff',
            'email' => 'counter@garment.test',
            'is_active' => true,
            'pin_enabled' => true,
        ]);
        $cashier->forceFill(['login_pin' => Hash::make('2580')])->save();
        $cashier->assignRole(User::ROLE_MANAGER);

        // Wrong PIN fails
        $this->post(route('login.pin'), ['identifier' => (string) $cashier->id, 'pin' => '0000'])
            ->assertSessionHasErrors('pin');
        $this->assertGuest();

        // Correct PIN logs in and stamps last_login_at
        $this->post(route('login.pin'), ['identifier' => (string) $cashier->id, 'pin' => '2580'])
            ->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($cashier);
        $this->assertNotNull($cashier->fresh()->last_login_at);

        // Logout & test rate limit (5 failed attempts -> 6th throttled)
        $this->post(route('logout'));

        for ($i = 0; $i < 5; $i++) {
            $this->post(route('login.pin'), ['identifier' => 'counter@garment.test', 'pin' => '9999'])
                ->assertSessionHasErrors('pin');
        }

        // 6th attempt even with correct PIN is blocked by RateLimiter
        $this->post(route('login.pin'), ['identifier' => 'counter@garment.test', 'pin' => '2580'])
            ->assertSessionHasErrors('pin');
        $this->assertGuest();
    }

    public function test_pin_login_rejects_disabled_pin_or_inactive_user(): void
    {
        $user = User::factory()->create(['is_active' => true, 'pin_enabled' => false]);
        $user->forceFill(['login_pin' => Hash::make('1234')])->save();

        $this->post(route('login.pin'), ['identifier' => (string) $user->id, 'pin' => '1234'])
            ->assertSessionHasErrors('pin');
        $this->assertGuest();

        $inactive = User::factory()->create(['is_active' => false, 'pin_enabled' => true]);
        $inactive->forceFill(['login_pin' => Hash::make('1234')])->save();

        $this->post(route('login.pin'), ['identifier' => (string) $inactive->id, 'pin' => '1234'])
            ->assertSessionHasErrors('pin');
        $this->assertGuest();
    }

    public function test_super_admin_protection_rules(): void
    {
        // Create a delegated user-admin role (has users.manage, NOT Super Admin)
        $role = Role::create(['name' => 'HR Admin', 'guard_name' => 'web']);
        $role->syncPermissions(['dashboard.view', 'users.manage']);

        $hrAdmin = User::factory()->create();
        $hrAdmin->assignRole($role);

        // Cannot edit or delete Super Admin
        $this->actingAs($hrAdmin)->get(route('users.edit', $this->superAdmin))->assertForbidden();
        $this->actingAs($hrAdmin)->delete(route('users.destroy', $this->superAdmin))->assertForbidden();

        // Cannot assign Super Admin role to a new user
        $this->actingAs($hrAdmin)->post(route('users.store'), [
            'name' => 'Rogue',
            'email' => 'rogue@garment.test',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
            'role' => User::ROLE_SUPER_ADMIN,
        ])->assertForbidden();

        // Cannot demote the last remaining Super Admin
        $this->actingAs($this->superAdmin)
            ->put(route('users.update', $this->superAdmin), [
                'name' => $this->superAdmin->name,
                'email' => $this->superAdmin->email,
                'role' => User::ROLE_MANAGER,
                'is_active' => 1,
            ])
            ->assertSessionHas('error');

        $this->assertTrue($this->superAdmin->fresh()->isSuperAdmin());
    }
}
