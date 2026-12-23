<?php

namespace Database\Seeders;

use App\Enums\AttendanceStatus;
use App\Enums\EmployeeStatus;
use App\Enums\SalaryAdvanceStatus;
use App\Enums\SalaryType;
use App\Models\Customer;
use App\Models\Employee;
use App\Models\EmployeeRole;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\FinishedProduct;
use App\Models\RawMaterial;
use App\Models\SalaryAdvance;
use App\Models\Supplier;
use App\Models\User;
use App\Services\AttendanceService;
use App\Services\ProductionService;
use App\Services\PurchaseService;
use App\Services\SalesService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

/**
 * Populates realistic garment factory demo data via the real ERP services
 * so stock_movements, expenses, dues, and dashboards stay 100% accurate.
 *
 * Run with: php artisan db:seed --class=DemoDataSeeder
 */
class DemoDataSeeder extends Seeder
{
    public function run(
        PurchaseService $purchaseService,
        ProductionService $productionService,
        SalesService $salesService,
        AttendanceService $attendanceService,
    ): void {
        $admin = User::where('email', 'admin@garment.test')->firstOrFail();
        $manager = User::where('email', 'manager@garment.test')->first();

        // Enable Quick PINs for quick testing (Admin: 1234, Manager: 5678)
        $admin->forceFill(['pin_enabled' => true, 'login_pin' => Hash::make('1234')])->save();
        if ($manager) {
            $manager->forceFill(['pin_enabled' => true, 'login_pin' => Hash::make('5678')])->save();
        }

        $loggedInBySeeder = false;
        if (! Auth::check()) {
            Auth::login($admin);
            $loggedInBySeeder = true;
        }

        // Update EmployeeRole default daily rates to realistic daily wages (LKR)
        $dailyRates = [
            'Helper' => 1500,
            'Machine Operator' => 2200,
            'Cutter' => 2600,
            'Supervisor' => 3200,
        ];
        foreach ($dailyRates as $name => $rate) {
            EmployeeRole::where('name', $name)->update(['default_salary' => $rate]);
        }

        // 1. Suppliers
        $supFabric = Supplier::firstOrCreate(['name' => 'Colombo Fabric Mills'], [
            'company_name' => 'Colombo Fabric Mills (Pvt) Ltd',
            'contact_person' => 'Ruwan Perera',
            'phone' => '011-2458900',
            'address' => 'Biyaagama Industrial Zone',
        ]);
        $supTrims = Supplier::firstOrCreate(['name' => 'Lanka Trims & Zippers'], [
            'company_name' => 'Lanka Trims',
            'contact_person' => 'Saman Kumara',
            'phone' => '077-3344556',
            'address' => 'Pettah, Colombo 11',
        ]);
        $supThread = Supplier::firstOrCreate(['name' => 'Kandy Thread House'], [
            'phone' => '081-2223344',
            'address' => 'Peradeniya Road, Kandy',
        ]);

        // 2. Raw Materials
        $cotton = RawMaterial::firstOrCreate(['sku' => 'RM-CTW-200'], [
            'name' => 'Cotton Twill 200gsm', 'category' => 'Fabric', 'color' => 'Navy Blue', 'unit' => 'meter', 'reorder_level' => 150,
        ]);
        $denim = RawMaterial::firstOrCreate(['sku' => 'RM-DNM-12'], [
            'name' => 'Denim Fabric 12oz', 'category' => 'Fabric', 'color' => 'Indigo', 'unit' => 'meter', 'reorder_level' => 80,
        ]);
        $poplin = RawMaterial::firstOrCreate(['sku' => 'RM-POP-WHT'], [
            'name' => 'White Poplin Shirting', 'category' => 'Fabric', 'color' => 'White', 'unit' => 'meter', 'reorder_level' => 100,
        ]);
        $thread = RawMaterial::firstOrCreate(['sku' => 'RM-THR-WHT'], [
            'name' => 'Polyester Sewing Thread', 'category' => 'Thread', 'color' => 'White', 'unit' => 'cone', 'reorder_level' => 25,
        ]);
        $zipper = RawMaterial::firstOrCreate(['sku' => 'RM-ZIP-YKK'], [
            'name' => 'YKK Metal Zipper 7"', 'category' => 'Trims', 'color' => 'Brass', 'unit' => 'piece', 'reorder_level' => 200,
        ]);
        $buttons = RawMaterial::firstOrCreate(['sku' => 'RM-BTN-PRL'], [
            'name' => 'Pearl Shirt Buttons', 'category' => 'Trims', 'color' => 'White', 'unit' => 'dozen', 'reorder_level' => 40,
        ]);

        // 3. Purchases (GRN) — only seed if no purchases exist yet
        if ($supFabric->purchases()->count() === 0) {
            // Paid GRN
            $purchaseService->createPurchase([
                'supplier_id' => $supFabric->id,
                'supplier_invoice_no' => 'CFM-2026-881',
                'purchase_date' => today()->subDays(12)->toDateString(),
                'paid_amount' => 165000,
                'payment_method' => 'bank_transfer',
                'items' => [
                    ['raw_material_id' => $cotton->id, 'quantity' => 180, 'unit_cost' => 450],
                    ['raw_material_id' => $denim->id, 'quantity' => 120, 'unit_cost' => 700],
                ],
            ]);

            // Partial GRN (has due)
            $purchaseService->createPurchase([
                'supplier_id' => $supTrims->id,
                'supplier_invoice_no' => 'LT-442',
                'purchase_date' => today()->subDays(6)->toDateString(),
                'due_date' => today()->addDays(10)->toDateString(),
                'paid_amount' => 15000,
                'payment_method' => 'cash',
                'items' => [
                    ['raw_material_id' => $zipper->id, 'quantity' => 300, 'unit_cost' => 85],
                    ['raw_material_id' => $buttons->id, 'quantity' => 30, 'unit_cost' => 250], // 30 <= 40 reorder -> Low Stock!
                ],
            ]);

            // Unpaid Overdue GRN
            $purchaseService->createPurchase([
                'supplier_id' => $supThread->id,
                'supplier_invoice_no' => 'KTH-109',
                'purchase_date' => today()->subDays(15)->toDateString(),
                'due_date' => today()->subDays(2)->toDateString(),
                'paid_amount' => 0,
                'payment_method' => 'cash',
                'items' => [
                    ['raw_material_id' => $poplin->id, 'quantity' => 160, 'unit_cost' => 380],
                    ['raw_material_id' => $thread->id, 'quantity' => 50, 'unit_cost' => 190],
                ],
            ]);
        }

        // 4. Finished Products
        $poloM = FinishedProduct::firstOrCreate(['sku' => 'FG-POLO-M-NVY'], [
            'name' => "Men's Polo Shirt", 'category' => 'Shirts', 'size' => 'M', 'color' => 'Navy Blue',
            'unit' => 'piece', 'cost_price' => 950, 'selling_price' => 1650, 'reorder_level' => 15,
        ]);
        $poloL = FinishedProduct::firstOrCreate(['sku' => 'FG-POLO-L-BLK'], [
            'name' => "Men's Polo Shirt", 'category' => 'Shirts', 'size' => 'L', 'color' => 'Black',
            'unit' => 'piece', 'cost_price' => 950, 'selling_price' => 1650, 'reorder_level' => 15,
        ]);
        $oxford = FinishedProduct::firstOrCreate(['sku' => 'FG-OXF-L-WHT'], [
            'name' => 'Formal Oxford Shirt', 'category' => 'Shirts', 'size' => 'L', 'color' => 'White',
            'unit' => 'piece', 'cost_price' => 1300, 'selling_price' => 2450, 'reorder_level' => 10,
        ]);
        $jeans = FinishedProduct::firstOrCreate(['sku' => 'FG-JNS-32-IND'], [
            'name' => 'Slim Fit Denim Jeans', 'category' => 'Trousers', 'size' => '32', 'color' => 'Indigo',
            'unit' => 'piece', 'cost_price' => 1850, 'selling_price' => 3400, 'reorder_level' => 10,
        ]);
        $uniform = FinishedProduct::firstOrCreate(['sku' => 'FG-UNI-S-WHT'], [
            'name' => 'School Uniform Shirt', 'category' => 'Uniforms', 'size' => 'S', 'color' => 'White',
            'unit' => 'piece', 'cost_price' => 650, 'selling_price' => 1150, 'reorder_level' => 20,
        ]);
        // Out of stock item (to test disabled state in POS)
        FinishedProduct::firstOrCreate(['sku' => 'FG-KRT-M-MRN'], [
            'name' => 'Ladies Cotton Kurta', 'category' => 'Ethnic', 'size' => 'M', 'color' => 'Maroon',
            'unit' => 'piece', 'cost_price' => 1200, 'selling_price' => 2200, 'reorder_level' => 10,
        ]);

        // 5. Employees
        $roles = EmployeeRole::pluck('id', 'name');
        $employeesData = [
            ['code' => 'EMP-0001', 'bio' => '1001', 'name' => 'Kasun Bandara', 'role' => 'Supervisor', 'rate' => 3200, 'phone' => '071-2233441'],
            ['code' => 'EMP-0002', 'bio' => '1002', 'name' => 'Nadeesha Silva', 'role' => 'Machine Operator', 'rate' => 2200, 'phone' => '077-8899112'],
            ['code' => 'EMP-0003', 'bio' => '1003', 'name' => 'Chamara Jayasinghe', 'role' => 'Cutter', 'rate' => 2600, 'phone' => '076-4455663'],
            ['code' => 'EMP-0004', 'bio' => '1004', 'name' => 'Dilini Fernando', 'role' => 'Machine Operator', 'rate' => 2300, 'phone' => '070-1122334'],
            ['code' => 'EMP-0005', 'bio' => '1005', 'name' => 'Pradeep Kumara', 'role' => 'Helper', 'rate' => 1500, 'phone' => '075-6677885'],
            ['code' => 'EMP-0006', 'bio' => '1006', 'name' => 'Tharushi Perera', 'role' => 'Helper', 'rate' => 1500, 'phone' => '078-9900116'],
        ];

        $employees = [];
        foreach ($employeesData as $e) {
            $employees[] = Employee::firstOrCreate(['employee_code' => $e['code']], [
                'biometric_id' => $e['bio'],
                'employee_role_id' => $roles[$e['role']],
                'name' => $e['name'],
                'phone' => $e['phone'],
                'joining_date' => today()->subMonths(6)->toDateString(),
                'salary_type' => SalaryType::Daily,
                'basic_salary' => $e['rate'],
                'status' => EmployeeStatus::Active,
            ]);
        }

        // 6. Daily Production & Manual Material Usage (only if not yet logged)
        if ($poloM->productions()->count() === 0) {
            $productionService->logDailyProduction([
                'production_date' => today()->subDay()->toDateString(),
                'supervisor_id' => $employees[0]->id,
                'items' => [
                    ['finished_product_id' => $poloM->id, 'quantity' => 45, 'rejected_quantity' => 1, 'notes' => 'Line 1'],
                    ['finished_product_id' => $jeans->id, 'quantity' => 30, 'rejected_quantity' => 0, 'notes' => 'Denim Line'],
                    ['finished_product_id' => $uniform->id, 'quantity' => 12, 'rejected_quantity' => 0, 'notes' => 'Low stock test'],
                ],
            ]);

            $productionService->logDailyProduction([
                'production_date' => today()->toDateString(),
                'supervisor_id' => $employees[0]->id,
                'items' => [
                    ['finished_product_id' => $poloL->id, 'quantity' => 40, 'rejected_quantity' => 2, 'notes' => 'Morning shift'],
                    ['finished_product_id' => $oxford->id, 'quantity' => 28, 'rejected_quantity' => 0, 'notes' => 'Export batch'],
                ],
            ]);

            // Deduct 50m cotton so Cotton Twill drops to 130m (<= 150 reorder -> Low Stock alert!)
            $productionService->recordMaterialUsage([
                'usage_date' => today()->toDateString(),
                'issued_to' => $employees[2]->id,
                'items' => [
                    ['raw_material_id' => $cotton->id, 'quantity' => 50, 'purpose' => 'Polo Shirts Cutting'],
                    ['raw_material_id' => $denim->id, 'quantity' => 35, 'purpose' => 'Jeans Cutting'],
                    ['raw_material_id' => $thread->id, 'quantity' => 12, 'purpose' => 'Sewing Floor'],
                ],
            ]);
        }

        // 7. Customers & Sales
        $cust1 = Customer::firstOrCreate(['name' => 'Nimal Textiles'], ['phone' => '077-1112233', 'address' => 'Kandy Town']);
        $cust2 = Customer::firstOrCreate(['name' => 'Fashion Hub Colombo'], ['phone' => '011-2998877', 'address' => 'Nugegoda']);
        $cust3 = Customer::firstOrCreate(['name' => 'City Garments'], ['phone' => '091-2233445', 'address' => 'Galle']);

        if ($cust1->sales()->count() === 0) {
            // Paid Cash Sale Today (Walk-in)
            $salesService->createSale([
                'customer_id' => null,
                'sale_date' => today()->toDateString(),
                'discount' => 0,
                'paid_amount' => 16500,
                'payment_method' => 'cash',
                'items' => [
                    ['finished_product_id' => $poloM->id, 'quantity' => 10, 'unit_price' => 1650],
                ],
            ]);

            // Partial Credit Sale (Nimal Textiles)
            $salesService->createSale([
                'customer_id' => $cust1->id,
                'sale_date' => today()->toDateString(),
                'discount' => 500,
                'paid_amount' => 20000,
                'payment_method' => 'bank_transfer',
                'items' => [
                    ['finished_product_id' => $jeans->id, 'quantity' => 10, 'unit_price' => 3400],
                    ['finished_product_id' => $oxford->id, 'quantity' => 5, 'unit_price' => 2450],
                ],
            ]);

            // Full Credit Sale (Fashion Hub Colombo)
            $salesService->createSale([
                'customer_id' => $cust2->id,
                'sale_date' => today()->subDays(2)->toDateString(),
                'discount' => 0,
                'paid_amount' => 0,
                'payment_method' => 'cash',
                'items' => [
                    ['finished_product_id' => $poloL->id, 'quantity' => 15, 'unit_price' => 1650],
                ],
            ]);
        }

        // 8. Attendance (last 5 days + today)
        for ($d = 5; $d >= 1; $d--) {
            $day = today()->subDays($d)->toDateString();
            $entries = [];
            foreach ($employees as $idx => $emp) {
                $entries[] = [
                    'employee_id' => $emp->id,
                    'status' => ($d === 2 && $idx === 4) ? AttendanceStatus::HalfDay->value : AttendanceStatus::Present->value,
                    'check_in' => '08:00',
                    'check_out' => ($d === 2 && $idx === 4) ? '13:00' : '17:00',
                ];
            }
            $attendanceService->saveDailySheet($day, $entries);
        }

        // Today's attendance: 4 Present, 1 Absent, 1 Paid Leave
        $attendanceService->saveDailySheet(today()->toDateString(), [
            ['employee_id' => $employees[0]->id, 'status' => 'present', 'check_in' => '07:55', 'check_out' => '17:00'],
            ['employee_id' => $employees[1]->id, 'status' => 'present', 'check_in' => '08:02', 'check_out' => '17:00'],
            ['employee_id' => $employees[2]->id, 'status' => 'present', 'check_in' => '08:00', 'check_out' => '17:00'],
            ['employee_id' => $employees[3]->id, 'status' => 'present', 'check_in' => '08:05', 'check_out' => '17:00'],
            ['employee_id' => $employees[4]->id, 'status' => 'absent'],
            ['employee_id' => $employees[5]->id, 'status' => 'paid_leave', 'remarks' => 'Medical leave'],
        ]);

        // 9. Salary Advances
        if (SalaryAdvance::count() === 0) {
            SalaryAdvance::create([
                'employee_id' => $employees[1]->id,
                'advance_date' => today()->subDays(3)->toDateString(),
                'amount' => 5000,
                'payment_method' => 'cash',
                'status' => SalaryAdvanceStatus::Approved,
                'reason' => 'Family emergency',
                'approved_by' => $admin->id,
                'approved_at' => now(),
            ]);
            SalaryAdvance::create([
                'employee_id' => $employees[2]->id,
                'advance_date' => today()->subDays(1)->toDateString(),
                'amount' => 3000,
                'payment_method' => 'cash',
                'status' => SalaryAdvanceStatus::Approved,
                'reason' => 'School books',
                'approved_by' => $admin->id,
                'approved_at' => now(),
            ]);
        }

        // 10. Manual Operating Expenses
        if (Expense::manual()->count() === 0) {
            $elec = ExpenseCategory::where('slug', 'electricity')->first();
            $maint = ExpenseCategory::where('slug', 'maintenance')->first();

            if ($elec) {
                Expense::create([
                    'expense_category_id' => $elec->id,
                    'expense_date' => today()->subDays(4)->toDateString(),
                    'amount' => 28500,
                    'payment_method' => 'bank_transfer',
                    'title' => 'CEB Factory Electricity Bill',
                    'reference_type' => 'manual',
                ]);
            }
            if ($maint) {
                Expense::create([
                    'expense_category_id' => $maint->id,
                    'expense_date' => today()->subDays(1)->toDateString(),
                    'amount' => 7500,
                    'payment_method' => 'cash',
                    'title' => 'Juki Overlock Machine Servicing',
                    'reference_type' => 'manual',
                ]);
            }
        }

        if ($loggedInBySeeder) {
            Auth::logout();
        }
    }
}
