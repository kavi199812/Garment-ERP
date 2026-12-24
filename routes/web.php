<?php

use App\Http\Controllers\AiAssistantController;
use App\Http\Controllers\AiSettingsController;
use App\Http\Controllers\AttendanceController;
use App\Http\Controllers\AuditLogController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\DailyProductionController;
use App\Http\Controllers\DailyProductionSummaryController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\EmployeeController;
use App\Http\Controllers\EmployeeRoleController;
use App\Http\Controllers\ExpenseCategoryController;
use App\Http\Controllers\ExpenseController;
use App\Http\Controllers\FinishedProductController;
use App\Http\Controllers\LeaveController;
use App\Http\Controllers\MaterialUsageController;
use App\Http\Controllers\PayrollController;
use App\Http\Controllers\PosController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\PurchaseController;
use App\Http\Controllers\RawMaterialController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\SalaryAdvanceController;
use App\Http\Controllers\SaleController;
use App\Http\Controllers\SupplierController;
use App\Http\Controllers\SupplierDueReportController;
use App\Http\Controllers\SupplierPaymentController;
use App\Http\Controllers\SystemMaintenanceController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/dashboard');

Route::middleware(['auth', 'active'])->group(function () {
    Route::get('/dashboard', DashboardController::class)
        ->middleware('permission:dashboard.view')
        ->name('dashboard');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('/profile/pin', [ProfileController::class, 'updatePin'])->name('profile.pin.update');

    /*
    |--------------------------------------------------------------------------
    | AI Assistant (Anthropic Claude + Tool Calling)
    |--------------------------------------------------------------------------
    */

    Route::prefix('ai-assistant')->name('ai-assistant.')->middleware('permission:ai_assistant.use')->group(function () {
        Route::get('/', [AiAssistantController::class, 'index'])->name('index');
        Route::get('/conversations/{conversation}', [AiAssistantController::class, 'show'])->name('conversations.show');
        Route::post('/send', [AiAssistantController::class, 'send'])->name('send');
        Route::delete('/conversations/{conversation}', [AiAssistantController::class, 'destroy'])->name('conversations.destroy');
    });

    /*
    |--------------------------------------------------------------------------
    | Inventory & Purchasing
    |--------------------------------------------------------------------------
    */

    Route::prefix('inventory/raw-materials')->name('raw-materials.')->group(function () {
        Route::get('/', [RawMaterialController::class, 'index'])->middleware('permission:raw_materials.view')->name('index');
        Route::get('/create', [RawMaterialController::class, 'create'])->middleware('permission:raw_materials.manage')->name('create');
        Route::post('/', [RawMaterialController::class, 'store'])->middleware('permission:raw_materials.manage')->name('store');
        Route::get('/{raw_material}', [RawMaterialController::class, 'show'])->middleware('permission:raw_materials.view')->name('show');
        Route::get('/{raw_material}/edit', [RawMaterialController::class, 'edit'])->middleware('permission:raw_materials.manage')->name('edit');
        Route::put('/{raw_material}', [RawMaterialController::class, 'update'])->middleware('permission:raw_materials.manage')->name('update');
        Route::delete('/{raw_material}', [RawMaterialController::class, 'destroy'])->middleware('permission:raw_materials.manage')->name('destroy');
    });

    Route::prefix('inventory/suppliers')->name('suppliers.')->group(function () {
        Route::get('/', [SupplierController::class, 'index'])->middleware('permission:suppliers.view')->name('index');
        Route::get('/create', [SupplierController::class, 'create'])->middleware('permission:suppliers.create')->name('create');
        Route::post('/', [SupplierController::class, 'store'])->middleware('permission:suppliers.create')->name('store');
        Route::get('/{supplier}', [SupplierController::class, 'show'])->middleware('permission:suppliers.view')->name('show');
        Route::get('/{supplier}/edit', [SupplierController::class, 'edit'])->middleware('permission:suppliers.edit')->name('edit');
        Route::put('/{supplier}', [SupplierController::class, 'update'])->middleware('permission:suppliers.edit')->name('update');
        Route::delete('/{supplier}', [SupplierController::class, 'destroy'])->middleware('permission:suppliers.delete')->name('destroy');
    });

    Route::prefix('inventory/purchases')->name('purchases.')->group(function () {
        Route::get('/', [PurchaseController::class, 'index'])->middleware('permission:purchases.view')->name('index');
        Route::get('/create', [PurchaseController::class, 'create'])->middleware('permission:purchases.create')->name('create');
        Route::post('/', [PurchaseController::class, 'store'])->middleware('permission:purchases.create')->name('store');
        Route::get('/{purchase}', [PurchaseController::class, 'show'])->middleware('permission:purchases.view')->name('show');
        Route::get('/{purchase}/print', [PurchaseController::class, 'print'])->middleware('permission:purchases.view')->name('print');

        Route::post('/{purchase}/payments', [SupplierPaymentController::class, 'store'])
            ->middleware('permission:supplier_payments.manage')
            ->name('payments.store');
    });

    Route::delete('inventory/supplier-payments/{supplier_payment}', [SupplierPaymentController::class, 'destroy'])
        ->middleware('permission:purchases.delete')
        ->name('supplier-payments.destroy');

    /*
    |--------------------------------------------------------------------------
    | Production
    |--------------------------------------------------------------------------
    */

    Route::prefix('production/finished-products')->name('finished-products.')->group(function () {
        Route::get('/', [FinishedProductController::class, 'index'])->middleware('permission:finished_products.view')->name('index');
        Route::get('/create', [FinishedProductController::class, 'create'])->middleware('permission:finished_products.manage')->name('create');
        Route::post('/', [FinishedProductController::class, 'store'])->middleware('permission:finished_products.manage')->name('store');
        Route::get('/{finished_product}', [FinishedProductController::class, 'show'])->middleware('permission:finished_products.view')->name('show');
        Route::get('/{finished_product}/edit', [FinishedProductController::class, 'edit'])->middleware('permission:finished_products.manage')->name('edit');
        Route::put('/{finished_product}', [FinishedProductController::class, 'update'])->middleware('permission:finished_products.manage')->name('update');
        Route::delete('/{finished_product}', [FinishedProductController::class, 'destroy'])->middleware('permission:finished_products.manage')->name('destroy');
    });

    Route::prefix('production/daily')->name('productions.')->group(function () {
        Route::get('/', [DailyProductionController::class, 'index'])->middleware('permission:production.view')->name('index');
        Route::get('/create', [DailyProductionController::class, 'create'])->middleware('permission:production.create')->name('create');
        Route::post('/', [DailyProductionController::class, 'store'])->middleware('permission:production.create')->name('store');
        Route::get('/summary', DailyProductionSummaryController::class)->middleware('permission:production.view|reports.production')->name('summary');
        Route::get('/{production}/edit', [DailyProductionController::class, 'edit'])->middleware('permission:production.create')->name('edit');
        Route::put('/{production}', [DailyProductionController::class, 'update'])->middleware('permission:production.create')->name('update');
        Route::delete('/{production}', [DailyProductionController::class, 'destroy'])->middleware('permission:production.delete')->name('destroy');
    });

    Route::prefix('production/material-usage')->name('material-usages.')->group(function () {
        Route::get('/', [MaterialUsageController::class, 'index'])->middleware('permission:material_usage.view')->name('index');
        Route::get('/create', [MaterialUsageController::class, 'create'])->middleware('permission:material_usage.create')->name('create');
        Route::post('/', [MaterialUsageController::class, 'store'])->middleware('permission:material_usage.create')->name('store');
        Route::delete('/{material_usage}', [MaterialUsageController::class, 'destroy'])->middleware('permission:material_usage.delete')->name('destroy');
    });

    /*
    |--------------------------------------------------------------------------
    | HR & Payroll
    |--------------------------------------------------------------------------
    */

    Route::prefix('hr/roles')->name('employee-roles.')->middleware('permission:employee_roles.manage')->group(function () {
        Route::get('/', [EmployeeRoleController::class, 'index'])->name('index');
        Route::get('/create', [EmployeeRoleController::class, 'create'])->name('create');
        Route::post('/', [EmployeeRoleController::class, 'store'])->name('store');
        Route::get('/{employee_role}/edit', [EmployeeRoleController::class, 'edit'])->name('edit');
        Route::put('/{employee_role}', [EmployeeRoleController::class, 'update'])->name('update');
        Route::delete('/{employee_role}', [EmployeeRoleController::class, 'destroy'])->name('destroy');
    });

    Route::prefix('hr/employees')->name('employees.')->group(function () {
        Route::get('/', [EmployeeController::class, 'index'])->middleware('permission:employees.view')->name('index');
        Route::get('/create', [EmployeeController::class, 'create'])->middleware('permission:employees.manage')->name('create');
        Route::post('/', [EmployeeController::class, 'store'])->middleware('permission:employees.manage')->name('store');
        Route::get('/{employee}', [EmployeeController::class, 'show'])->middleware('permission:employees.view')->name('show');
        Route::get('/{employee}/edit', [EmployeeController::class, 'edit'])->middleware('permission:employees.manage')->name('edit');
        Route::put('/{employee}', [EmployeeController::class, 'update'])->middleware('permission:employees.manage')->name('update');
        Route::delete('/{employee}', [EmployeeController::class, 'destroy'])->middleware('permission:employees.manage')->name('destroy');
    });

    Route::prefix('hr/attendance')->name('attendance.')->group(function () {
        Route::get('/', [AttendanceController::class, 'index'])->middleware('permission:attendance.view|attendance.manage')->name('index');
        Route::post('/', [AttendanceController::class, 'store'])->middleware('permission:attendance.manage')->name('store');
        Route::post('/import', [AttendanceController::class, 'import'])->middleware('permission:attendance.sync')->name('import');
    });

    Route::prefix('hr/leaves')->name('leaves.')->middleware('permission:leaves.manage')->group(function () {
        Route::get('/', [LeaveController::class, 'index'])->name('index');
        Route::post('/', [LeaveController::class, 'store'])->name('store');
        Route::delete('/{attendance}', [LeaveController::class, 'destroy'])->name('destroy');
    });

    Route::prefix('hr/advances')->name('advances.')->group(function () {
        Route::get('/', [SalaryAdvanceController::class, 'index'])->middleware('permission:advances.view|advances.manage')->name('index');
        Route::post('/', [SalaryAdvanceController::class, 'store'])->middleware('permission:advances.manage')->name('store');
        Route::delete('/{advance}', [SalaryAdvanceController::class, 'destroy'])->middleware('permission:advances.manage')->name('destroy');
    });

    Route::prefix('hr/payroll')->name('payrolls.')->group(function () {
        Route::get('/', [PayrollController::class, 'index'])->middleware('permission:payroll.view')->name('index');
        Route::post('/generate', [PayrollController::class, 'generate'])->middleware('permission:payroll.generate')->name('generate');
        Route::post('/bulk-pay', [PayrollController::class, 'bulkPay'])->middleware('permission:payroll.pay')->name('bulk-pay');
        Route::post('/{payroll}/pay', [PayrollController::class, 'pay'])->middleware('permission:payroll.pay')->name('pay');
        Route::get('/{payroll}/print', [PayrollController::class, 'print'])->middleware('permission:payroll.view')->name('print');
    });

    /*
    |--------------------------------------------------------------------------
    | POS & Sales
    |--------------------------------------------------------------------------
    */

    Route::prefix('sales/customers')->name('customers.')->group(function () {
        Route::get('/', [CustomerController::class, 'index'])->middleware('permission:customers.view')->name('index');
        Route::get('/create', [CustomerController::class, 'create'])->middleware('permission:customers.manage')->name('create');
        Route::post('/', [CustomerController::class, 'store'])->middleware('permission:customers.manage')->name('store');
        Route::get('/{customer}', [CustomerController::class, 'show'])->middleware('permission:customers.view')->name('show');
        Route::get('/{customer}/edit', [CustomerController::class, 'edit'])->middleware('permission:customers.manage')->name('edit');
        Route::put('/{customer}', [CustomerController::class, 'update'])->middleware('permission:customers.manage')->name('update');
        Route::delete('/{customer}', [CustomerController::class, 'destroy'])->middleware('permission:customers.manage')->name('destroy');
    });

    Route::prefix('sales/pos')->name('pos.')->group(function () {
        Route::get('/', [PosController::class, 'create'])->middleware('permission:pos.access')->name('create');
        Route::post('/', [PosController::class, 'store'])->middleware('permission:sales.create')->name('store');
    });

    Route::prefix('sales/invoices')->name('sales.')->group(function () {
        Route::get('/', [SaleController::class, 'index'])->middleware('permission:sales.view')->name('index');
        Route::get('/{sale}', [SaleController::class, 'show'])->middleware('permission:sales.view')->name('show');
        Route::post('/{sale}/collect', [SaleController::class, 'collectPayment'])->middleware('permission:sales.collect_payment')->name('collect');
        Route::get('/{sale}/print', [SaleController::class, 'print'])->middleware('permission:sales.view')->name('print');
    });

    /*
    |--------------------------------------------------------------------------
    | Expenses
    |--------------------------------------------------------------------------
    */

    Route::prefix('expenses/categories')->name('expense-categories.')->middleware('permission:expense_categories.manage')->group(function () {
        Route::get('/', [ExpenseCategoryController::class, 'index'])->name('index');
        Route::post('/', [ExpenseCategoryController::class, 'store'])->name('store');
        Route::put('/{expense_category}', [ExpenseCategoryController::class, 'update'])->name('update');
        Route::delete('/{expense_category}', [ExpenseCategoryController::class, 'destroy'])->name('destroy');
    });

    Route::prefix('expenses')->name('expenses.')->group(function () {
        Route::get('/', [ExpenseController::class, 'index'])->middleware('permission:expenses.view')->name('index');
        Route::get('/create', [ExpenseController::class, 'create'])->middleware('permission:expenses.create')->name('create');
        Route::post('/', [ExpenseController::class, 'store'])->middleware('permission:expenses.create')->name('store');
        Route::get('/{expense}/edit', [ExpenseController::class, 'edit'])->middleware('permission:expenses.edit')->name('edit');
        Route::put('/{expense}', [ExpenseController::class, 'update'])->middleware('permission:expenses.edit')->name('update');
        Route::delete('/{expense}', [ExpenseController::class, 'destroy'])->middleware('permission:expenses.delete')->name('destroy');
    });

    /*
    |--------------------------------------------------------------------------
    | Reports
    |--------------------------------------------------------------------------
    */

    Route::prefix('reports')->name('reports.')->group(function () {
        Route::get('/', [ReportController::class, 'index'])
            ->middleware('permission:reports.stock|reports.production|reports.sales_dues|reports.supplier_dues|reports.attendance_payroll|reports.profit_loss')
            ->name('index');
        Route::get('/profit-loss', [ReportController::class, 'profitAndLoss'])->middleware('permission:reports.profit_loss')->name('profit-loss');
        Route::get('/stock-valuation', [ReportController::class, 'stockValuation'])->middleware('permission:reports.stock')->name('stock-valuation');
        Route::get('/sales-dues', [ReportController::class, 'salesAndCustomerDues'])->middleware('permission:reports.sales_dues')->name('sales-dues');
        Route::get('/supplier-dues', SupplierDueReportController::class)->middleware('permission:reports.supplier_dues')->name('supplier-dues');
        Route::get('/attendance-payroll', [ReportController::class, 'attendanceAndPayroll'])->middleware('permission:reports.attendance_payroll')->name('attendance-payroll');
    });

    /*
    |--------------------------------------------------------------------------
    | System Admin: Users & Dynamic Roles/Permissions
    |--------------------------------------------------------------------------
    */

    Route::prefix('admin/users')->name('users.')->middleware('permission:users.manage')->group(function () {
        Route::get('/', [UserController::class, 'index'])->name('index');
        Route::get('/create', [UserController::class, 'create'])->name('create');
        Route::post('/', [UserController::class, 'store'])->name('store');
        Route::get('/{user}/edit', [UserController::class, 'edit'])->name('edit');
        Route::put('/{user}', [UserController::class, 'update'])->name('update');
        Route::delete('/{user}', [UserController::class, 'destroy'])->name('destroy');
    });

    Route::prefix('admin/roles')->name('roles.')->middleware('permission:roles.manage')->group(function () {
        Route::get('/', [RoleController::class, 'index'])->name('index');
        Route::get('/create', [RoleController::class, 'create'])->name('create');
        Route::post('/', [RoleController::class, 'store'])->name('store');
        Route::get('/{role}/edit', [RoleController::class, 'edit'])->name('edit');
        Route::put('/{role}', [RoleController::class, 'update'])->name('update');
        Route::delete('/{role}', [RoleController::class, 'destroy'])->name('destroy');
    });

    // Strictly Read-Only Audit Logs
    Route::get('admin/audit-logs', [AuditLogController::class, 'index'])
        ->middleware('permission:audit_logs.view')
        ->name('audit-logs.index');

    // System Settings: AI Assistant Configuration
    Route::prefix('settings/ai-assistant')->name('settings.ai-assistant.')->middleware('permission:settings.manage')->group(function () {
        Route::get('/', [AiSettingsController::class, 'edit'])->name('edit');
        Route::put('/', [AiSettingsController::class, 'update'])->name('update');
        Route::post('/test', [AiSettingsController::class, 'testConnection'])->name('test');
    });

    // Super Admin Only: Database & System Maintenance (no SSH required)
    Route::prefix('admin/maintenance')->name('system.maintenance.')->middleware('role:Super Admin')->group(function () {
        Route::get('/', [SystemMaintenanceController::class, 'index'])->name('index');
        Route::post('/migrate', [SystemMaintenanceController::class, 'migrate'])->name('migrate');
        Route::post('/seed', [SystemMaintenanceController::class, 'seed'])->name('seed');
        Route::post('/seed-demo', [SystemMaintenanceController::class, 'seedDemo'])->name('seed-demo');
        Route::post('/clear-cache', [SystemMaintenanceController::class, 'clearCache'])->name('clear-cache');
    });
});

require __DIR__.'/auth.php';
