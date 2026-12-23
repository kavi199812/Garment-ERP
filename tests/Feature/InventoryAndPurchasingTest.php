<?php

namespace Tests\Feature;

use App\Enums\PaymentStatus;
use App\Enums\StockDirection;
use App\Enums\StockMovementType;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\Purchase;
use App\Models\RawMaterial;
use App\Models\StockMovement;
use App\Models\Supplier;
use App\Models\SupplierPayment;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InventoryAndPurchasingTest extends TestCase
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

    public function test_manager_can_manage_suppliers_and_view_supplier_details(): void
    {
        $this->actingAs($this->manager)
            ->post(route('suppliers.store'), [
                'name' => 'Apex Textiles',
                'phone' => '0300-1234567',
                'address' => 'Industrial Area',
                'notes' => '30 days credit',
            ])
            ->assertRedirect();

        $supplier = Supplier::where('name', 'Apex Textiles')->firstOrFail();

        $this->actingAs($this->manager)
            ->get(route('suppliers.show', $supplier))
            ->assertOk()
            ->assertSee('Apex Textiles')
            ->assertSee('Total Purchased')
            ->assertSee('Current Due Balance');

        $this->actingAs($this->manager)
            ->put(route('suppliers.update', $supplier), [
                'name' => 'Apex Textiles Ltd',
                'phone' => '0300-9999999',
                'is_active' => 1,
            ])
            ->assertRedirect(route('suppliers.show', $supplier));

        $this->assertDatabaseHas('suppliers', ['id' => $supplier->id, 'name' => 'Apex Textiles Ltd']);
    }

    public function test_raw_materials_crud_opening_stock_low_stock_and_history(): void
    {
        $this->actingAs($this->manager)
            ->post(route('raw-materials.store'), [
                'name' => 'Cotton Twill 200gsm',
                'sku' => 'rm-ct-001',
                'unit' => 'meter',
                'current_stock' => 20,
                'opening_unit_cost' => 150,
                'reorder_level' => 25,
            ])
            ->assertRedirect(route('raw-materials.index'));

        $material = RawMaterial::where('sku', 'RM-CT-001')->firstOrFail();
        $this->assertEquals(20.0, (float) $material->current_stock);
        $this->assertEquals(150.0, (float) $material->average_cost);
        $this->assertTrue($material->isLowStock());

        $this->assertDatabaseHas('stock_movements', [
            'item_type' => 'raw_material',
            'item_id' => $material->id,
            'type' => StockMovementType::Opening->value,
            'direction' => StockDirection::In->value,
            'quantity' => 20,
            'balance_after' => 20,
        ]);

        // Index highlights Low Stock badge
        $this->actingAs($this->manager)
            ->get(route('raw-materials.index'))
            ->assertOk()
            ->assertSee('Low Stock');

        // JSON stock history endpoint for modal
        $this->actingAs($this->manager)
            ->getJson(route('raw-materials.show', $material))
            ->assertOk()
            ->assertJsonPath('material.sku', 'RM-CT-001')
            ->assertJsonCount(1, 'movements');
    }

    public function test_purchase_invoice_updates_stock_movements_payments_and_expenses(): void
    {
        $supplier = Supplier::create(['name' => 'Metro Fabrics']);
        $fabric = RawMaterial::create(['name' => 'Denim 12oz', 'sku' => 'RM-DNM-1', 'unit' => 'meter', 'reorder_level' => 50]);
        $thread = RawMaterial::create(['name' => 'Poly Thread', 'sku' => 'RM-THR-1', 'unit' => 'cone', 'reorder_level' => 10]);

        $this->actingAs($this->manager)
            ->post(route('purchases.store'), [
                'supplier_id' => $supplier->id,
                'supplier_invoice_no' => 'MF-901',
                'purchase_date' => today()->toDateString(),
                'paid_amount' => 4000,
                'payment_method' => 'bank_transfer',
                'items' => [
                    ['raw_material_id' => $fabric->id, 'quantity' => 100, 'unit_cost' => 100],
                    ['raw_material_id' => $thread->id, 'quantity' => 20, 'unit_cost' => 50],
                ],
            ])
            ->assertRedirect();

        $purchase = Purchase::firstOrFail();
        $this->assertEquals(11000.0, (float) $purchase->total_amount);
        $this->assertEquals(4000.0, (float) $purchase->paid_amount);
        $this->assertEquals(7000.0, $purchase->due_amount);
        $this->assertSame(PaymentStatus::Partial, $purchase->payment_status);

        // Stock updated
        $this->assertEquals(100.0, (float) $fabric->fresh()->current_stock);
        $this->assertEquals(20.0, (float) $thread->fresh()->current_stock);

        // Stock movements logged with reference_type = purchase
        $this->assertSame(2, StockMovement::where('reference_type', 'purchase')->where('reference_id', $purchase->id)->count());

        // Supplier payment + auto-synced expense under Raw Materials
        $payment = SupplierPayment::where('purchase_id', $purchase->id)->firstOrFail();
        $rawMaterialsCatId = ExpenseCategory::bySlug(ExpenseCategory::RAW_MATERIALS)->id;

        $this->assertDatabaseHas('expenses', [
            'expense_category_id' => $rawMaterialsCatId,
            'reference_type' => 'supplier_payment',
            'reference_id' => $payment->id,
            'amount' => 4000,
        ]);

        // Printable A4 GRN works
        $this->actingAs($this->manager)
            ->get(route('purchases.print', $purchase))
            ->assertOk()
            ->assertSee($purchase->reference_no)
            ->assertSee('Denim 12oz');
    }

    public function test_partial_payment_validation_and_settlement_with_expense_sync(): void
    {
        $supplier = Supplier::create(['name' => 'Thread Co']);
        $thread = RawMaterial::create(['name' => 'Black Thread', 'sku' => 'RM-BLK-1', 'unit' => 'cone', 'reorder_level' => 5]);

        $this->actingAs($this->manager)->post(route('purchases.store'), [
            'supplier_id' => $supplier->id,
            'purchase_date' => today()->toDateString(),
            'paid_amount' => 0,
            'payment_method' => 'cash',
            'items' => [
                ['raw_material_id' => $thread->id, 'quantity' => 10, 'unit_cost' => 100],
            ],
        ]);

        $purchase = Purchase::firstOrFail();
        $this->assertSame(PaymentStatus::Unpaid, $purchase->payment_status);

        // Reject overpayment > due_amount (1000)
        $this->actingAs($this->manager)
            ->post(route('purchases.payments.store', $purchase), [
                'payment_date' => today()->toDateString(),
                'amount' => 1500,
                'payment_method' => 'cash',
            ])
            ->assertSessionHasErrors('amount');

        // Pay 400 -> partial
        $this->actingAs($this->manager)
            ->post(route('purchases.payments.store', $purchase), [
                'payment_date' => today()->toDateString(),
                'amount' => 400,
                'payment_method' => 'cash',
            ])
            ->assertSessionHasNoErrors();

        $purchase->refresh();
        $this->assertSame(PaymentStatus::Partial, $purchase->payment_status);
        $this->assertEquals(400.0, (float) $purchase->paid_amount);

        // Pay remaining 600 -> paid
        $this->actingAs($this->manager)
            ->post(route('purchases.payments.store', $purchase), [
                'payment_date' => today()->toDateString(),
                'amount' => 600,
                'payment_method' => 'bank_transfer',
            ])
            ->assertSessionHasNoErrors();

        $purchase->refresh();
        $this->assertSame(PaymentStatus::Paid, $purchase->payment_status);
        $this->assertEquals(0.0, $purchase->due_amount);
        $this->assertSame(2, Expense::where('reference_type', 'supplier_payment')->count());
    }

    public function test_only_admin_can_delete_purchases_or_reverse_payments(): void
    {
        $supplier = Supplier::create(['name' => 'Zipper World']);
        $zipper = RawMaterial::create(['name' => 'YKK Zipper', 'sku' => 'RM-ZIP-1', 'unit' => 'piece', 'reorder_level' => 100]);

        $this->actingAs($this->manager)->post(route('purchases.store'), [
            'supplier_id' => $supplier->id,
            'purchase_date' => today()->toDateString(),
            'paid_amount' => 500,
            'payment_method' => 'cash',
            'items' => [
                ['raw_material_id' => $zipper->id, 'quantity' => 50, 'unit_cost' => 20],
            ],
        ]);

        $purchase = Purchase::firstOrFail();
        $payment = SupplierPayment::firstOrFail();

        // Manager forbidden from reversing payment or deleting purchase
        $this->actingAs($this->manager)->delete(route('supplier-payments.destroy', $payment))->assertForbidden();
        $this->actingAs($this->manager)->delete(route('purchases.destroy', $purchase))->assertForbidden();

        // Admin reverses payment -> purchase becomes unpaid, synced expense removed
        $this->actingAs($this->admin)->delete(route('supplier-payments.destroy', $payment))->assertRedirect();
        $this->assertDatabaseMissing('supplier_payments', ['id' => $payment->id]);
        $this->assertSame(0, Expense::where('reference_type', 'supplier_payment')->where('reference_id', $payment->id)->count());
        $this->assertSame(PaymentStatus::Unpaid, $purchase->fresh()->payment_status);

        // Admin deletes purchase -> stock reversed back to 0 via immutable PurchaseReturn movement
        $this->actingAs($this->admin)->delete(route('purchases.destroy', $purchase))->assertRedirect(route('purchases.index'));
        $this->assertSoftDeleted('purchases', ['id' => $purchase->id]);
        $this->assertEquals(0.0, (float) $zipper->fresh()->current_stock);
        $this->assertDatabaseHas('stock_movements', [
            'item_type' => 'raw_material',
            'item_id' => $zipper->id,
            'type' => StockMovementType::PurchaseReturn->value,
            'direction' => StockDirection::Out->value,
            'quantity' => 50,
            'balance_after' => 0,
        ]);
    }

    public function test_supplier_due_report_shows_unpaid_balances_and_filters(): void
    {
        $supplierA = Supplier::create(['name' => 'Alpha Mills']);
        $supplierB = Supplier::create(['name' => 'Beta Yarns']);
        $fabric = RawMaterial::create(['name' => 'Linen', 'sku' => 'RM-LIN-1', 'unit' => 'meter', 'reorder_level' => 10]);

        $this->actingAs($this->admin)->post(route('purchases.store'), [
            'supplier_id' => $supplierA->id,
            'purchase_date' => today()->subDays(10)->toDateString(),
            'due_date' => today()->subDays(2)->toDateString(),
            'paid_amount' => 200,
            'payment_method' => 'cash',
            'items' => [['raw_material_id' => $fabric->id, 'quantity' => 10, 'unit_cost' => 100]],
        ]);

        $this->actingAs($this->admin)->post(route('purchases.store'), [
            'supplier_id' => $supplierB->id,
            'purchase_date' => today()->toDateString(),
            'paid_amount' => 500,
            'payment_method' => 'cash',
            'items' => [['raw_material_id' => $fabric->id, 'quantity' => 5, 'unit_cost' => 100]],
        ]);

        // Only Alpha Mills has unpaid balance (800); Beta Yarns is paid in full
        $this->actingAs($this->manager)
            ->get(route('reports.supplier-dues'))
            ->assertOk()
            ->assertSee('Alpha Mills')
            ->assertSee('800.00')
            ->assertDontSee('1 unpaid invoice(s) · Beta Yarns');
    }
}
