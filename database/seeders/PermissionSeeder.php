<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class PermissionSeeder extends Seeder
{
    /**
     * Granular module-grouped permissions.
     * Single source of truth for seeding AND the Roles & Permissions checkbox matrix UI.
     *
     * @var array<string, array<string, string>>
     */
    public const MODULES = [
        'Dashboard' => [
            'dashboard.view' => 'View Dashboard',
            'dashboard.view_financials' => 'View Dashboard Financials (Expenses & Net Profit)',
        ],
        'Inventory & Purchasing' => [
            'suppliers.view' => 'View Suppliers',
            'suppliers.create' => 'Create Suppliers',
            'suppliers.edit' => 'Edit Suppliers',
            'suppliers.delete' => 'Delete Suppliers',
            'raw_materials.view' => 'View Raw Materials & History',
            'raw_materials.manage' => 'Manage Raw Materials',
            'purchases.view' => 'View Purchase Invoices',
            'purchases.create' => 'Create Purchase Invoices (GRN)',
            'purchases.delete' => 'Delete Purchase Invoices & Reverse Payments',
            'supplier_payments.manage' => 'Record Supplier Payments',
        ],
        'Production' => [
            'finished_products.view' => 'View Finished Products & History',
            'finished_products.manage' => 'Manage Finished Products',
            'production.view' => 'View Daily Production',
            'production.create' => 'Log / Edit Daily Production',
            'production.delete' => 'Delete Daily Production & Reverse Stock',
            'material_usage.view' => 'View Material Usage',
            'material_usage.create' => 'Record Manual Material Usage',
            'material_usage.delete' => 'Delete Material Usage & Restore Stock',
        ],
        'POS & Sales' => [
            'customers.view' => 'View Customers',
            'customers.manage' => 'Manage Customers',
            'pos.access' => 'Access POS Screen',
            'sales.view' => 'View Sales Invoices',
            'sales.create' => 'Create Sales Invoices',
            'sales.delete' => 'Delete Sales Invoices & Restore Stock',
            'sales.collect_payment' => 'Collect Credit Sale Payments',
        ],
        'HR & Payroll' => [
            'employee_roles.manage' => 'Manage Employee Roles & Daily Rates',
            'employees.view' => 'View Employees',
            'employees.manage' => 'Manage Employees & Daily Rates',
            'attendance.view' => 'View Attendance',
            'attendance.manage' => 'Manage Daily Attendance Sheet',
            'attendance.sync' => 'Import / Sync Biometric Attendance',
            'leaves.manage' => 'Manage Employee Leaves',
            'advances.view' => 'View Salary Advances',
            'advances.manage' => 'Manage Salary Advances',
            'payroll.view' => 'View Payroll & Pay Slips',
            'payroll.generate' => 'Generate Monthly Payroll',
            'payroll.pay' => 'Mark Payroll as Paid',
        ],
        'Expenses' => [
            'expense_categories.manage' => 'Manage Expense Categories',
            'expenses.view' => 'View Expenses',
            'expenses.create' => 'Add Manual Expenses',
            'expenses.edit' => 'Edit Manual Expenses',
            'expenses.delete' => 'Delete Manual Expenses',
        ],
        'Reports' => [
            'reports.stock' => 'Stock Valuation Report',
            'reports.production' => 'Production & Usage Summary Report',
            'reports.sales_dues' => 'Sales & Customer Due Report',
            'reports.supplier_dues' => 'Supplier Due Report',
            'reports.attendance_payroll' => 'Attendance & Payroll Summary Report',
            'reports.profit_loss' => 'Profit & Loss (P&L) Report',
        ],
        'System Admin' => [
            'roles.manage' => 'Manage Roles & Permissions',
            'users.manage' => 'Manage User Accounts & PINs',
            'audit_logs.view' => 'View Audit & Activity Logs (Read-Only)',
            'settings.manage' => 'Manage System & AI Assistant Settings',
        ],
        'AI Assistant' => [
            'ai_assistant.use' => 'Use AI Assistant',
        ],
    ];

    /**
     * Starter operational permissions for the seeded Manager role (editable dynamically by Super Admin).
     *
     * @var array<int, string>
     */
    public const MANAGER_STARTER_PERMISSIONS = [
        'dashboard.view',
        'suppliers.view', 'suppliers.create', 'suppliers.edit', 'suppliers.delete',
        'raw_materials.view', 'raw_materials.manage',
        'purchases.view', 'purchases.create', 'supplier_payments.manage',
        'finished_products.view', 'finished_products.manage',
        'production.view', 'production.create',
        'material_usage.view', 'material_usage.create',
        'customers.view', 'customers.manage',
        'pos.access', 'sales.view', 'sales.create', 'sales.collect_payment',
        'employees.view', 'attendance.view', 'attendance.manage', 'attendance.sync', 'leaves.manage',
        'expense_categories.manage', 'expenses.view', 'expenses.create', 'expenses.edit',
        'reports.stock', 'reports.production', 'reports.sales_dues', 'reports.supplier_dues',
    ];

    /** @return array<int, string> */
    public static function allPermissions(): array
    {
        $all = [];
        foreach (self::MODULES as $permissions) {
            foreach (array_keys($permissions) as $perm) {
                $all[] = $perm;
            }
        }

        return $all;
    }

    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $all = self::allPermissions();
        foreach ($all as $name) {
            Permission::firstOrCreate(['name' => $name, 'guard_name' => 'web']);
        }

        // Super Admin always has all permissions (and also bypasses checks via Gate::before)
        Role::firstOrCreate(['name' => User::ROLE_SUPER_ADMIN, 'guard_name' => 'web'])
            ->syncPermissions($all);

        // Starter Manager role: only seed starter permissions if it currently has none,
        // so Super Admin customizations via the UI are never overwritten on re-seed.
        $manager = Role::firstOrCreate(['name' => User::ROLE_MANAGER, 'guard_name' => 'web']);
        if ($manager->permissions()->count() === 0) {
            $manager->syncPermissions(self::MANAGER_STARTER_PERMISSIONS);
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
