<?php

namespace Tests\Feature;

use App\Enums\PaymentStatus;
use App\Enums\StockDirection;
use App\Enums\StockMovementType;
use App\Models\Customer;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\FinishedProduct;
use App\Models\Sale;
use App\Models\User;
use App\Services\StockService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PosExpensesAndReportsTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $manager;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);

        $this->admin = User::where('email', 'admin@garment.test')->firstOrFail();
        $this->manager = User::where('email', 'manager@garment.test')->firstOrFail();
    }

    public function test_customers_crud_and_ledger_view(): void
    {
        $this->actingAs($this->manager)
            ->post(route('customers.store'), [
                'name' => 'Style Mart',
                'phone' => '0321-7778899',
                'address' => 'Main Market',
            ])
            ->assertRedirect();

        $customer = Customer::where('name', 'Style Mart')->firstOrFail();

        $this->actingAs($this->manager)
            ->get(route('customers.show', $customer))
            ->assertOk()
            ->assertSee('Style Mart')
            ->assertSee('Current Due Balance');
    }

    public function test_pos_checkout_stock_deduction_partial_collection_printing_and_admin_delete(): void
    {
        $customer = Customer::create(['name' => 'City Garments']);
        $shirt = FinishedProduct::create([
            'name' => 'Formal Shirt', 'sku' => 'FG-FS-M', 'size' => 'M', 'color' => 'White',
            'unit' => 'piece', 'cost_price' => 600, 'selling_price' => 1000, 'reorder_level' => 5,
        ]);
        app(StockService::class)->recordMovement($shirt, StockMovementType::Opening, StockDirection::In, 20, 600);

        // Reject quantity exceeding stock (25 > 20)
        $this->actingAs($this->manager)
            ->post(route('pos.store'), [
                'customer_id' => $customer->id,
                'payment_method' => 'cash',
                'paid_amount' => 1000,
                'items' => [['finished_product_id' => $shirt->id, 'quantity' => 25, 'unit_price' => 1000]],
            ])
            ->assertSessionHasErrors('items.0.quantity');

        // Reject credit/partial sale for Walk-in Customer (no customer_id)
        $this->actingAs($this->manager)
            ->post(route('pos.store'), [
                'customer_id' => null,
                'payment_method' => 'cash',
                'paid_amount' => 0,
                'items' => [['finished_product_id' => $shirt->id, 'quantity' => 1, 'unit_price' => 1000]],
            ])
            ->assertSessionHasErrors('customer_id');

        // Quick Add Customer via POS AJAX JSON returns 201
        $this->actingAs($this->manager)
            ->postJson(route('customers.store'), [
                'name' => 'Quick POS Buyer',
                'phone' => '077-5550000',
            ])
            ->assertCreated()
            ->assertJsonPath('name', 'Quick POS Buyer');

        // Valid POS sale: 5 shirts @ 1000 - 200 discount = 4800 total, 2000 paid -> partial (2800 due)
        $this->actingAs($this->manager)
            ->post(route('pos.store'), [
                'customer_id' => $customer->id,
                'discount' => 200,
                'payment_method' => 'cash',
                'paid_amount' => 2000,
                'items' => [['finished_product_id' => $shirt->id, 'quantity' => 5, 'unit_price' => 1000]],
            ])
            ->assertRedirect();

        $sale = Sale::firstOrFail();
        $this->assertStringStartsWith('INV-', $sale->invoice_no);
        $this->assertEquals(4800.0, (float) $sale->total_amount);
        $this->assertEquals(2000.0, (float) $sale->paid_amount);
        $this->assertEquals(2800.0, $sale->due_amount);
        $this->assertSame(PaymentStatus::Partial, $sale->payment_status);
        $this->assertEquals(15.0, (float) $shirt->fresh()->current_stock);

        $this->assertDatabaseHas('stock_movements', [
            'item_type' => 'finished_product',
            'item_id' => $shirt->id,
            'reference_type' => 'sale',
            'reference_id' => $sale->id,
            'type' => StockMovementType::Sale->value,
            'direction' => StockDirection::Out->value,
            'quantity' => 5,
            'balance_after' => 15,
        ]);

        // Collect remaining 2800 -> paid
        $this->actingAs($this->manager)
            ->post(route('sales.collect', $sale), ['amount' => 3000, 'payment_method' => 'cash'])
            ->assertSessionHasErrors('amount');

        $this->actingAs($this->manager)
            ->post(route('sales.collect', $sale), ['amount' => 2800, 'payment_method' => 'bank_transfer'])
            ->assertSessionHasNoErrors();

        $this->assertSame(PaymentStatus::Paid, $sale->fresh()->payment_status);

        // Print A4 and 80mm Thermal views
        $this->actingAs($this->manager)->get(route('sales.print', [$sale, 'format' => 'a4']))->assertOk()->assertSee($sale->invoice_no);
        $this->actingAs($this->manager)->get(route('sales.print', [$sale, 'format' => 'thermal']))->assertOk()->assertSee('SALES RECEIPT');

        // Manager cannot delete sale; Admin can and stock is restored to 20
        $this->actingAs($this->manager)->delete(route('sales.destroy', $sale))->assertForbidden();
        $this->actingAs($this->admin)->delete(route('sales.destroy', $sale))->assertRedirect(route('sales.index'));
        $this->assertSoftDeleted('sales', ['id' => $sale->id]);
        $this->assertEquals(20.0, (float) $shirt->fresh()->current_stock);
    }

    public function test_expenses_manual_entry_auto_sync_protection_and_rbac(): void
    {
        $electricity = ExpenseCategory::where('slug', 'electricity')->firstOrFail();
        $salaries = ExpenseCategory::where('slug', ExpenseCategory::SALARIES)->firstOrFail();

        // Manager adds a manual expense
        $this->actingAs($this->manager)
            ->post(route('expenses.store'), [
                'expense_category_id' => $electricity->id,
                'expense_date' => today()->toDateString(),
                'amount' => 15000,
                'payment_method' => 'bank_transfer',
                'title' => 'Factory Power Bill',
            ])
            ->assertRedirect(route('expenses.index'));

        $manual = Expense::where('title', 'Factory Power Bill')->firstOrFail();
        $this->assertSame('manual', $manual->reference_type);
        $this->assertFalse($manual->isAutoSynced());

        // Seed an auto-synced payroll expense
        $payrollExpense = Expense::create([
            'expense_category_id' => $salaries->id,
            'expense_date' => today()->toDateString(),
            'amount' => 50000,
            'payment_method' => 'cash',
            'title' => 'Salary Payment — Secret Payroll',
            'reference_type' => 'payroll',
            'reference_id' => 999,
        ]);

        // Manager does NOT see payroll expense and cannot delete manual expenses
        $this->actingAs($this->manager)
            ->get(route('expenses.index'))
            ->assertOk()
            ->assertSee('Factory Power Bill')
            ->assertDontSee('Secret Payroll');

        $this->actingAs($this->manager)->delete(route('expenses.destroy', $manual))->assertForbidden();

        // Admin CANNOT edit or delete auto-synced payroll expense directly from Expenses screen
        $this->actingAs($this->admin)->get(route('expenses.edit', $payrollExpense))->assertRedirect(route('expenses.index'));
        $this->actingAs($this->admin)->delete(route('expenses.destroy', $payrollExpense))->assertRedirect();
        $this->assertDatabaseHas('expenses', ['id' => $payrollExpense->id, 'deleted_at' => null]);

        // Admin CAN delete manual expense
        $this->actingAs($this->admin)->delete(route('expenses.destroy', $manual))->assertRedirect(route('expenses.index'));
        $this->assertSoftDeleted('expenses', ['id' => $manual->id]);
    }

    public function test_reports_rbac_profit_loss_csv_export_and_dashboard_visibility(): void
    {
        // Manager cannot view P&L or Attendance/Payroll report, and does not see Est. Net Profit on Dashboard
        $this->actingAs($this->manager)->get(route('reports.profit-loss'))->assertForbidden();
        $this->actingAs($this->manager)->get(route('reports.attendance-payroll'))->assertForbidden();
        $this->actingAs($this->manager)->get(route('dashboard'))->assertOk()->assertDontSee('Est. Net Profit');

        // Manager CAN view Stock Valuation and Sales/Customer Dues
        $this->actingAs($this->manager)->get(route('reports.stock-valuation'))->assertOk();
        $this->actingAs($this->manager)->get(route('reports.sales-dues'))->assertOk();

        // Admin CAN view P&L, Attendance/Payroll, CSV export, and full Dashboard
        $this->actingAs($this->admin)->get(route('dashboard'))->assertOk()->assertSee('Est. Net Profit');
        $this->actingAs($this->admin)->get(route('reports.profit-loss'))->assertOk()->assertSee('Net Profit / Loss');
        $this->actingAs($this->admin)->get(route('reports.attendance-payroll'))->assertOk();

        $this->actingAs($this->admin)
            ->get(route('reports.profit-loss', ['export' => 'csv']))
            ->assertOk()
            ->assertHeader('Content-Type', 'text/csv; charset=UTF-8');
    }
}
