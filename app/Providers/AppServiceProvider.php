<?php

namespace App\Providers;

use App\Models\AiConversation;
use App\Models\Attendance;
use App\Models\Customer;
use App\Models\DailyProduction;
use App\Models\Employee;
use App\Models\EmployeeRole;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\FinishedProduct;
use App\Models\MaterialUsage;
use App\Models\Payroll;
use App\Models\Purchase;
use App\Models\RawMaterial;
use App\Models\SalaryAdvance;
use App\Models\Sale;
use App\Models\Supplier;
use App\Models\SupplierPayment;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Store short, stable aliases in *_type columns (stock_movements, expenses, Spatie pivots)
        // instead of FQCNs, so refactoring namespaces never corrupts existing rows.
        Relation::enforceMorphMap([
            'user' => User::class,
            'employee' => Employee::class,
            'attendance' => Attendance::class,
            'raw_material' => RawMaterial::class,
            'finished_product' => FinishedProduct::class,
            'supplier' => Supplier::class,
            'customer' => Customer::class,
            'purchase' => Purchase::class,
            'supplier_payment' => SupplierPayment::class,
            'production' => DailyProduction::class,
            'usage' => MaterialUsage::class,
            'sale' => Sale::class,
            'payroll' => Payroll::class,
            'salary_advance' => SalaryAdvance::class,
            'expense' => Expense::class,
            'employee_role' => EmployeeRole::class,
            'expense_category' => ExpenseCategory::class,
            'role' => \Spatie\Permission\Models\Role::class,
            'permission' => \Spatie\Permission\Models\Permission::class,
            'ai_conversation' => AiConversation::class,
        ]);

        // Catch N+1 queries, silently discarded attributes, etc. during development.
        Model::shouldBeStrict(! $this->app->isProduction());

        // Super Admin is a super-user: automatically passes every permission / policy check.
        Gate::before(fn (User $user) => $user->hasRole(User::ROLE_SUPER_ADMIN) ? true : null);

        // Automatically stamp request IP and User-Agent on every activity log entry.
        \Spatie\Activitylog\Models\Activity::creating(function (\Spatie\Activitylog\Models\Activity $activity): void {
            if (app()->bound('request') && request()->ip()) {
                $props = $activity->properties ?? collect();
                if (! $props->has('ip_address')) {
                    $props = $props->put('ip_address', request()->ip());
                }
                if (! $props->has('user_agent')) {
                    $props = $props->put('user_agent', substr((string) request()->userAgent(), 0, 255));
                }
                $activity->properties = $props;
            }
        });
    }
}
