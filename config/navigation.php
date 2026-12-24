<?php

/*
|--------------------------------------------------------------------------
| Sidebar navigation
|--------------------------------------------------------------------------
| Single source of truth for the admin sidebar. Each item may define:
|   label, icon (see components/icon.blade.php), route, active (route pattern),
|   can (string|array permission – item hidden when user lacks it), children.
| A group is shown only if at least one child is visible to the user.
*/

return [
    [
        'label' => 'Dashboard',
        'icon' => 'home',
        'route' => 'dashboard',
        'active' => 'dashboard',
        'can' => 'dashboard.view',
    ],
    [
        'label' => 'Inventory & Purchasing',
        'icon' => 'cube',
        'children' => [
            ['label' => 'Raw Materials', 'route' => 'raw-materials.index', 'active' => 'raw-materials.*', 'can' => 'raw_materials.view'],
            ['label' => 'Suppliers', 'route' => 'suppliers.index', 'active' => 'suppliers.*', 'can' => 'suppliers.view'],
            ['label' => 'Purchases & Dues', 'route' => 'purchases.index', 'active' => 'purchases.*', 'can' => 'purchases.view'],
            ['label' => 'Supplier Due Report', 'route' => 'reports.supplier-dues', 'active' => 'reports.supplier-dues', 'can' => 'reports.supplier_dues'],
        ],
    ],
    [
        'label' => 'Production',
        'icon' => 'cog',
        'children' => [
            ['label' => 'Finished Products', 'route' => 'finished-products.index', 'active' => 'finished-products.*', 'can' => 'finished_products.view'],
            ['label' => 'Daily Finished Goods', 'route' => 'productions.index', 'active' => 'productions.index|productions.create|productions.edit', 'can' => 'production.view'],
            ['label' => 'Manual Material Usage', 'route' => 'material-usages.index', 'active' => 'material-usages.*', 'can' => 'material_usage.view'],
            ['label' => 'Daily Summary Report', 'route' => 'productions.summary', 'active' => 'productions.summary', 'can' => ['production.view', 'reports.production']],
        ],
    ],
    [
        'label' => 'POS & Sales',
        'icon' => 'cart',
        'children' => [
            ['label' => 'New Sale (POS)', 'route' => 'pos.create', 'active' => 'pos.*', 'can' => 'pos.access'],
            ['label' => 'Invoices', 'route' => 'sales.index', 'active' => 'sales.*', 'can' => 'sales.view'],
            ['label' => 'Customers', 'route' => 'customers.index', 'active' => 'customers.*', 'can' => 'customers.view'],
        ],
    ],
    [
        'label' => 'HR & Payroll',
        'icon' => 'users',
        'children' => [
            ['label' => 'Employee Roles', 'route' => 'employee-roles.index', 'active' => 'employee-roles.*', 'can' => 'employee_roles.manage'],
            ['label' => 'Employees', 'route' => 'employees.index', 'active' => 'employees.*', 'can' => 'employees.view'],
            ['label' => 'Attendance & Sync', 'route' => 'attendance.index', 'active' => 'attendance.*', 'can' => ['attendance.view', 'attendance.manage']],
            ['label' => 'Leaves', 'route' => 'leaves.index', 'active' => 'leaves.*', 'can' => 'leaves.manage'],
            ['label' => 'Salary Advances', 'route' => 'advances.index', 'active' => 'advances.*', 'can' => 'advances.view'],
            ['label' => 'Payroll', 'route' => 'payrolls.index', 'active' => 'payrolls.*', 'can' => 'payroll.view'],
        ],
    ],
    [
        'label' => 'Expenses',
        'icon' => 'banknotes',
        'children' => [
            ['label' => 'All Expenses', 'route' => 'expenses.index', 'active' => 'expenses.*', 'can' => 'expenses.view'],
            ['label' => 'Expense Categories', 'route' => 'expense-categories.index', 'active' => 'expense-categories.*', 'can' => 'expense_categories.manage'],
        ],
    ],
    [
        'label' => 'Reports',
        'icon' => 'chart',
        'route' => 'reports.index',
        'active' => 'reports.*',
        'can' => ['reports.stock', 'reports.production', 'reports.sales_dues', 'reports.supplier_dues', 'reports.attendance_payroll', 'reports.profit_loss'],
    ],
    [
        'label' => 'System Admin',
        'icon' => 'wrench',
        'children' => [
            ['label' => 'User Accounts', 'route' => 'users.index', 'active' => 'users.*', 'can' => 'users.manage'],
            ['label' => 'Roles & Permissions', 'route' => 'roles.index', 'active' => 'roles.*', 'can' => 'roles.manage'],
            ['label' => 'Audit Logs', 'route' => 'audit-logs.index', 'active' => 'audit-logs.*', 'can' => 'audit_logs.view'],
            ['label' => 'DB & Maintenance', 'route' => 'system.maintenance.index', 'active' => 'system.maintenance.*', 'role' => 'Super Admin'],
        ],
    ],
    [
        'label' => 'Settings',
        'icon' => 'cog',
        'children' => [
            ['label' => 'AI Assistant', 'route' => 'settings.ai-assistant.edit', 'active' => 'settings.ai-assistant.*', 'can' => 'settings.manage'],
        ],
    ],
];
