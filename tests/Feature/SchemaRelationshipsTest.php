<?php

namespace Tests\Feature;

use App\Enums\StockDirection;
use App\Enums\StockMovementType;
use App\Models\Employee;
use App\Models\EmployeeRole;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\Payroll;
use App\Models\Purchase;
use App\Models\RawMaterial;
use App\Models\StockMovement;
use App\Models\Supplier;
use App\Models\SupplierPayment;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use LogicException;
use Tests\TestCase;

/**
 * Smoke-tests the schema: foreign keys, polymorphic aliases and key relationships.
 */
class SchemaRelationshipsTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeders_create_reference_data(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->assertEqualsCanonicalizing(
            ['Helper', 'Machine Operator', 'Cutter', 'Supervisor'],
            EmployeeRole::pluck('name')->all()
        );
        $this->assertEqualsCanonicalizing(
            ['Electricity', 'Water', 'Rent', 'Maintenance', 'Salaries', 'Raw Materials'],
            ExpenseCategory::pluck('name')->all()
        );
    }

    public function test_stock_movement_and_expense_polymorphic_links(): void
    {
        $this->seed(DatabaseSeeder::class);

        $supplier = Supplier::create(['name' => 'Fabric House']);
        $material = RawMaterial::create(['name' => 'Cotton Twill', 'sku' => 'RM-001', 'unit' => 'meter', 'reorder_level' => 50]);
        $purchase = Purchase::create([
            'reference_no' => 'PUR-0001', 'supplier_id' => $supplier->id, 'purchase_date' => today(),
            'subtotal' => 1000, 'total_amount' => 1000, 'payment_status' => 'unpaid',
        ]);
        $purchase->items()->create(['raw_material_id' => $material->id, 'quantity' => 100, 'unit_cost' => 10, 'total' => 1000]);

        $movement = StockMovement::create([
            'item_type' => $material->getMorphClass(), 'item_id' => $material->id,
            'reference_type' => $purchase->getMorphClass(), 'reference_id' => $purchase->id,
            'type' => StockMovementType::Purchase, 'direction' => StockDirection::In,
            'quantity' => 100, 'unit_cost' => 10, 'balance_after' => 100, 'movement_date' => today(),
        ]);

        $this->assertDatabaseHas('stock_movements', ['item_type' => 'raw_material', 'reference_type' => 'purchase']);
        $this->assertTrue($movement->fresh()->item->is($material));
        $this->assertTrue($movement->fresh()->reference->is($purchase));
        $this->assertCount(1, $material->stockMovements);

        $payment = SupplierPayment::create(['supplier_id' => $supplier->id, 'purchase_id' => $purchase->id, 'payment_date' => today(), 'amount' => 400]);
        Expense::create([
            'expense_category_id' => ExpenseCategory::bySlug(ExpenseCategory::RAW_MATERIALS)->id,
            'expense_date' => today(), 'amount' => 400, 'title' => 'Payment to Fabric House',
            'reference_type' => $payment->getMorphClass(), 'reference_id' => $payment->id,
        ]);

        $this->assertSame(1000.0, $supplier->balanceDue() + 400.0);
        $this->assertCount(1, $payment->expenses);
        $this->assertTrue($payment->expenses->first()->isAutoSynced());
    }

    public function test_stock_movements_are_immutable(): void
    {
        $material = RawMaterial::create(['name' => 'Thread', 'sku' => 'RM-002', 'unit' => 'cone']);
        $movement = StockMovement::create([
            'item_type' => 'raw_material', 'item_id' => $material->id,
            'type' => StockMovementType::Opening, 'direction' => StockDirection::In,
            'quantity' => 10, 'balance_after' => 10, 'movement_date' => today(),
        ]);

        $this->expectException(LogicException::class);
        $movement->update(['quantity' => 5]);
    }

    public function test_employee_payroll_and_attendance_constraints(): void
    {
        $this->seed(DatabaseSeeder::class);

        $employee = Employee::create([
            'employee_code' => 'EMP-001', 'biometric_id' => '1001',
            'employee_role_id' => EmployeeRole::where('name', 'Cutter')->value('id'),
            'name' => 'Ali Raza', 'joining_date' => today()->subYear(), 'basic_salary' => 28000,
        ]);

        $employee->attendances()->create(['attendance_date' => today(), 'status' => 'present', 'source' => 'biometric']);

        $payroll = Payroll::create([
            'employee_id' => $employee->id,
            'period_start' => today()->startOfMonth(), 'period_end' => today()->endOfMonth(),
            'net_salary' => 28000,
        ]);

        $advance = $employee->salaryAdvances()->create(['advance_date' => today(), 'amount' => 5000, 'status' => 'approved']);
        $payroll->advanceDeductions()->attach($advance->id, ['amount' => 5000]);

        $this->assertSame('Cutter', $employee->role->name);
        $this->assertSame(5000.0, $employee->outstandingAdvanceBalance());
        $this->assertSame('5000.00', $payroll->advanceDeductions->first()->pivot->amount);

        // Unique (employee_id, attendance_date)
        $this->expectException(\Illuminate\Database\UniqueConstraintViolationException::class);
        $employee->attendances()->create(['attendance_date' => today(), 'status' => 'absent', 'source' => 'manual']);
    }
}
