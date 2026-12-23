<?php

namespace Tests\Feature;

use App\Enums\StockDirection;
use App\Enums\StockMovementType;
use App\Models\DailyProduction;
use App\Models\FinishedProduct;
use App\Models\MaterialUsage;
use App\Models\RawMaterial;
use App\Models\StockMovement;
use App\Models\User;
use App\Services\StockService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductionAndMaterialUsageTest extends TestCase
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

    public function test_finished_products_crud_badges_and_stock_history_modal(): void
    {
        $this->actingAs($this->manager)
            ->post(route('finished-products.store'), [
                'name' => 'Men Polo Shirt',
                'sku' => 'fg-polo-m',
                'size' => 'M',
                'color' => 'Navy',
                'unit' => 'piece',
                'selling_price' => 1200,
                'reorder_level' => 10,
                'current_stock' => 5,
            ])
            ->assertRedirect(route('finished-products.index'));

        $product = FinishedProduct::where('sku', 'FG-POLO-M')->firstOrFail();
        $this->assertEquals(5.0, (float) $product->current_stock);

        // Low stock badge displayed on catalog
        $this->actingAs($this->manager)
            ->get(route('finished-products.index'))
            ->assertOk()
            ->assertSee('Men Polo Shirt')
            ->assertSee('Low Stock');

        // JSON stock history for modal
        $this->actingAs($this->manager)
            ->getJson(route('finished-products.show', $product))
            ->assertOk()
            ->assertJsonPath('product.sku', 'FG-POLO-M')
            ->assertJsonCount(1, 'movements');
    }

    public function test_multi_row_daily_production_increments_stock_and_logs_movements(): void
    {
        $poloM = FinishedProduct::create([
            'name' => 'Polo Shirt', 'sku' => 'FG-P-M', 'size' => 'M', 'unit' => 'piece', 'selling_price' => 1000, 'reorder_level' => 5,
        ]);
        $poloL = FinishedProduct::create([
            'name' => 'Polo Shirt', 'sku' => 'FG-P-L', 'size' => 'L', 'unit' => 'piece', 'selling_price' => 1000, 'reorder_level' => 5,
        ]);

        $this->actingAs($this->manager)
            ->post(route('productions.store'), [
                'production_date' => today()->toDateString(),
                'items' => [
                    ['finished_product_id' => $poloM->id, 'quantity' => 40, 'rejected_quantity' => 2, 'notes' => 'Line A'],
                    ['finished_product_id' => $poloL->id, 'quantity' => 35, 'rejected_quantity' => 0, 'notes' => 'Line B'],
                ],
            ])
            ->assertRedirect(route('productions.index'));

        $this->assertSame(2, DailyProduction::count());
        $this->assertEquals(40.0, (float) $poloM->fresh()->current_stock);
        $this->assertEquals(35.0, (float) $poloL->fresh()->current_stock);

        $firstProd = DailyProduction::where('finished_product_id', $poloM->id)->firstOrFail();
        $this->assertSame($this->manager->id, $firstProd->created_by);

        $this->assertDatabaseHas('stock_movements', [
            'item_type' => 'finished_product',
            'item_id' => $poloM->id,
            'reference_type' => 'production',
            'reference_id' => $firstProd->id,
            'type' => StockMovementType::Production->value,
            'direction' => StockDirection::In->value,
            'quantity' => 40,
            'balance_after' => 40,
        ]);

        // Manager can edit quantity (delta adjustment logged), but CANNOT delete
        $this->actingAs($this->manager)
            ->put(route('productions.update', $firstProd), [
                'production_date' => today()->toDateString(),
                'quantity' => 45,
                'rejected_quantity' => 1,
                'supervisor_id' => null,
                'notes' => 'Updated count',
            ])
            ->assertRedirect(route('productions.index'));

        $this->assertEquals(45.0, (float) $poloM->fresh()->current_stock);
        $this->actingAs($this->manager)->delete(route('productions.destroy', $firstProd))->assertForbidden();

        // Admin CAN delete and reverse stock back to 0
        $this->actingAs($this->admin)->delete(route('productions.destroy', $firstProd))->assertRedirect(route('productions.index'));
        $this->assertDatabaseMissing('daily_productions', ['id' => $firstProd->id]);
        $this->assertEquals(0.0, (float) $poloM->fresh()->current_stock);
    }

    public function test_manual_material_usage_validates_stock_deducts_and_supports_admin_reversal(): void
    {
        $fabric = RawMaterial::create(['name' => 'Cotton Jersey', 'sku' => 'RM-CJ-1', 'unit' => 'meter', 'reorder_level' => 20]);
        app(StockService::class)->recordMovement($fabric, StockMovementType::Opening, StockDirection::In, 100, 200);

        // Reject quantity exceeding current_stock (100)
        $this->actingAs($this->manager)
            ->post(route('material-usages.store'), [
                'usage_date' => today()->toDateString(),
                'items' => [
                    ['raw_material_id' => $fabric->id, 'quantity' => 120, 'purpose' => 'Over request'],
                ],
            ])
            ->assertSessionHasErrors('items.0.quantity');

        // Reject combined duplicate rows exceeding current_stock (60 + 50 = 110 > 100)
        $this->actingAs($this->manager)
            ->post(route('material-usages.store'), [
                'usage_date' => today()->toDateString(),
                'items' => [
                    ['raw_material_id' => $fabric->id, 'quantity' => 60, 'purpose' => 'Line 1'],
                    ['raw_material_id' => $fabric->id, 'quantity' => 50, 'purpose' => 'Line 2'],
                ],
            ])
            ->assertSessionHasErrors('items.1.quantity');

        // Valid deduction (30 meters)
        $this->actingAs($this->manager)
            ->post(route('material-usages.store'), [
                'usage_date' => today()->toDateString(),
                'items' => [
                    ['raw_material_id' => $fabric->id, 'quantity' => 30, 'purpose' => 'Cutting floor'],
                ],
            ])
            ->assertRedirect(route('material-usages.index'));

        $usage = MaterialUsage::firstOrFail();
        $this->assertSame($this->manager->id, $usage->created_by);
        $this->assertEquals(70.0, (float) $fabric->fresh()->current_stock);

        $this->assertDatabaseHas('stock_movements', [
            'item_type' => 'raw_material',
            'item_id' => $fabric->id,
            'reference_type' => 'usage',
            'reference_id' => $usage->id,
            'type' => StockMovementType::MaterialUsage->value,
            'direction' => StockDirection::Out->value,
            'quantity' => 30,
            'balance_after' => 70,
        ]);

        // Manager cannot delete usage; Admin can and stock is restored to 100
        $this->actingAs($this->manager)->delete(route('material-usages.destroy', $usage))->assertForbidden();
        $this->actingAs($this->admin)->delete(route('material-usages.destroy', $usage))->assertRedirect(route('material-usages.index'));
        $this->assertEquals(100.0, (float) $fabric->fresh()->current_stock);
    }

    public function test_printable_daily_production_summary_displays_both_output_and_usage(): void
    {
        $shirt = FinishedProduct::create(['name' => 'Oxford Shirt', 'sku' => 'FG-OX-L', 'size' => 'L', 'unit' => 'piece', 'selling_price' => 1500]);
        $fabric = RawMaterial::create(['name' => 'Oxford Cloth', 'sku' => 'RM-OX-1', 'unit' => 'meter', 'reorder_level' => 10]);
        app(StockService::class)->recordMovement($fabric, StockMovementType::Opening, StockDirection::In, 200, 100);

        $this->actingAs($this->manager)->post(route('productions.store'), [
            'production_date' => today()->toDateString(),
            'items' => [['finished_product_id' => $shirt->id, 'quantity' => 25]],
        ]);

        $this->actingAs($this->manager)->post(route('material-usages.store'), [
            'usage_date' => today()->toDateString(),
            'items' => [['raw_material_id' => $fabric->id, 'quantity' => 45, 'purpose' => 'Shirts batch']],
        ]);

        $this->actingAs($this->manager)
            ->get(route('productions.summary', ['from' => today()->toDateString(), 'to' => today()->toDateString()]))
            ->assertOk()
            ->assertSee('Oxford Shirt')
            ->assertSee('25.00')
            ->assertSee('Oxford Cloth')
            ->assertSee('45.00');
    }
}
