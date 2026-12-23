<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardAccessTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_root_redirects_guests_to_login(): void
    {
        $this->get('/')->assertRedirect('/dashboard');
        $this->get('/dashboard')->assertRedirect('/login');
    }

    public function test_registration_is_disabled(): void
    {
        $this->get('/register')->assertNotFound();
    }

    public function test_admin_and_manager_can_view_dashboard_and_modules(): void
    {
        foreach (['admin@garment.test', 'manager@garment.test'] as $email) {
            $user = User::where('email', $email)->firstOrFail();

            $this->actingAs($user)->get('/dashboard')
                ->assertOk()
                ->assertSee('Inventory &amp; Purchasing', false)
                ->assertSee('HR &amp; Payroll', false);

            $routes = $email === 'admin@garment.test'
                ? ['raw-materials.index', 'purchases.index', 'pos.create', 'employees.index', 'payrolls.index', 'expenses.index', 'reports.index']
                : ['raw-materials.index', 'purchases.index', 'pos.create', 'employees.index', 'attendance.index', 'leaves.index', 'expenses.index', 'reports.index'];

            foreach ($routes as $route) {
                $this->actingAs($user)->get(route($route))->assertOk();
            }
        }
    }

    public function test_user_without_role_is_forbidden(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get('/dashboard')->assertForbidden();
    }

    public function test_inactive_user_cannot_log_in(): void
    {
        $user = User::factory()->create(['is_active' => false]);

        $this->post('/login', ['email' => $user->email, 'password' => 'password']);

        $this->assertGuest();
    }

    public function test_active_user_can_log_in_and_last_login_is_stamped(): void
    {
        $this->post('/login', ['email' => 'admin@garment.test', 'password' => 'password'])
            ->assertRedirect('/dashboard');

        $this->assertAuthenticated();
        $this->assertNotNull(User::where('email', 'admin@garment.test')->value('last_login_at'));
    }
}
