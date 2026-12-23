<?php

namespace App\Services;

use App\Enums\StockDirection;
use App\Enums\StockMovementType;
use App\Models\DailyProduction;
use App\Models\FinishedProduct;
use App\Models\MaterialUsage;
use App\Models\RawMaterial;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class ProductionService
{
    public function __construct(
        private readonly StockService $stockService,
    ) {}

    public function generateBatchNo(string $date): string
    {
        $prefix = 'PRD-'.Carbon::parse($date)->format('Ymd').'-';

        $last = DailyProduction::query()
            ->where('batch_no', 'like', $prefix.'%')
            ->orderByDesc('id')
            ->value('batch_no');

        $next = $last ? ((int) str_replace($prefix, '', $last)) + 1 : 1;

        return $prefix.str_pad((string) $next, 3, '0', STR_PAD_LEFT);
    }

    /**
     * Log one or more finished goods production rows for a date, incrementing finished stock
     * and recording immutable 'in' stock movements (reference_type = 'production').
     *
     * @return Collection<int, DailyProduction>
     */
    public function logDailyProduction(array $data): Collection
    {
        return DB::transaction(function () use ($data) {
            $date = $data['production_date'];
            $supervisorId = $data['supervisor_id'] ?? null;
            $created = collect();

            foreach ($data['items'] as $row) {
                $product = FinishedProduct::findOrFail((int) $row['finished_product_id']);
                $qty = round((float) $row['quantity'], 3);
                $rejected = round((float) ($row['rejected_quantity'] ?? 0), 3);

                $production = DailyProduction::create([
                    'batch_no' => $this->generateBatchNo($date),
                    'production_date' => $date,
                    'finished_product_id' => $product->id,
                    'quantity' => $qty,
                    'rejected_quantity' => $rejected,
                    'unit_cost' => (float) $product->cost_price,
                    'supervisor_id' => $supervisorId ?: null,
                    'notes' => $row['notes'] ?? null,
                ]);

                $this->stockService->recordMovement(
                    item: $product,
                    type: StockMovementType::Production,
                    direction: StockDirection::In,
                    quantity: $qty,
                    unitCost: (float) $product->cost_price,
                    reference: $production,
                    movementDate: $date,
                    notes: $production->notes ?: "Daily production {$production->batch_no}",
                );

                $created->push($production);
            }

            return $created;
        });
    }

    /**
     * Update an existing daily production entry, logging a delta stock adjustment if quantity changed.
     */
    public function updateDailyProduction(DailyProduction $production, array $data): DailyProduction
    {
        return DB::transaction(function () use ($production, $data) {
            /** @var DailyProduction $locked */
            $locked = DailyProduction::lockForUpdate()->with('finishedProduct')->findOrFail($production->id);

            $oldQty = round((float) $locked->quantity, 3);
            $newQty = round((float) $data['quantity'], 3);
            $delta = round($newQty - $oldQty, 3);

            $locked->update([
                'production_date' => $data['production_date'],
                'quantity' => $newQty,
                'rejected_quantity' => round((float) ($data['rejected_quantity'] ?? 0), 3),
                'supervisor_id' => $data['supervisor_id'] ?: null,
                'notes' => $data['notes'] ?? null,
            ]);

            if ($delta != 0.0) {
                $this->stockService->recordMovement(
                    item: $locked->finishedProduct,
                    type: StockMovementType::Adjustment,
                    direction: $delta > 0 ? StockDirection::In : StockDirection::Out,
                    quantity: abs($delta),
                    unitCost: (float) $locked->unit_cost,
                    reference: $locked,
                    movementDate: $data['production_date'],
                    notes: "Edited production {$locked->batch_no} ({$oldQty} → {$newQty})",
                );
            }

            return $locked->fresh(['finishedProduct', 'supervisor']);
        });
    }

    /**
     * Admin-only reversal & deletion of a daily production entry.
     */
    public function deleteDailyProduction(DailyProduction $production): void
    {
        DB::transaction(function () use ($production) {
            /** @var DailyProduction $locked */
            $locked = DailyProduction::lockForUpdate()->with('finishedProduct')->findOrFail($production->id);

            $this->stockService->recordMovement(
                item: $locked->finishedProduct,
                type: StockMovementType::Adjustment,
                direction: StockDirection::Out,
                quantity: (float) $locked->quantity,
                unitCost: (float) $locked->unit_cost,
                reference: $locked,
                movementDate: today()->toDateString(),
                notes: "Reversal of deleted production {$locked->batch_no}",
            );

            $batchNo = $locked->batch_no;
            $qty = (float) $locked->quantity;
            $locked->delete();

            activity('production')
                ->event('deleted')
                ->withProperties([
                    'batch_no' => $batchNo,
                    'quantity' => $qty,
                    'ip_address' => request()?->ip(),
                ])
                ->log("Deleted Daily Production #{$batchNo} (Qty: {$qty})");
        });
    }

    /**
     * Record manual raw material usage (one or more rows), decrementing raw material stock
     * and logging immutable 'out' stock movements (reference_type = 'usage').
     *
     * @return Collection<int, MaterialUsage>
     */
    public function recordMaterialUsage(array $data): Collection
    {
        return DB::transaction(function () use ($data) {
            $date = $data['usage_date'];
            $issuedTo = $data['issued_to'] ?? null;
            $created = collect();

            foreach ($data['items'] as $row) {
                $material = RawMaterial::findOrFail((int) $row['raw_material_id']);
                $qty = round((float) $row['quantity'], 3);
                $unitCost = (float) $material->average_cost;
                $totalCost = round($qty * $unitCost, 2);

                $usage = MaterialUsage::create([
                    'raw_material_id' => $material->id,
                    'usage_date' => $date,
                    'quantity' => $qty,
                    'unit_cost' => $unitCost,
                    'total_cost' => $totalCost,
                    'purpose' => $row['purpose'] ?? null,
                    'issued_to' => $issuedTo ?: null,
                ]);

                $this->stockService->recordMovement(
                    item: $material,
                    type: StockMovementType::MaterialUsage,
                    direction: StockDirection::Out,
                    quantity: $qty,
                    unitCost: $unitCost,
                    reference: $usage,
                    movementDate: $date,
                    notes: $usage->purpose ?: 'Manual material usage',
                );

                $created->push($usage);
            }

            return $created;
        });
    }

    /**
     * Admin-only reversal & deletion of a manual raw material usage entry.
     */
    public function deleteMaterialUsage(MaterialUsage $usage): void
    {
        DB::transaction(function () use ($usage) {
            /** @var MaterialUsage $locked */
            $locked = MaterialUsage::lockForUpdate()->with('rawMaterial')->findOrFail($usage->id);

            $this->stockService->recordMovement(
                item: $locked->rawMaterial,
                type: StockMovementType::Adjustment,
                direction: StockDirection::In,
                quantity: (float) $locked->quantity,
                unitCost: (float) $locked->unit_cost,
                reference: $locked,
                movementDate: today()->toDateString(),
                notes: "Reversal of deleted material usage #{$locked->id}",
            );

            $usageId = $locked->id;
            $materialName = $locked->rawMaterial->name;
            $qty = (float) $locked->quantity;
            $locked->delete();

            activity('production')
                ->event('deleted')
                ->withProperties([
                    'material_usage_id' => $usageId,
                    'raw_material' => $materialName,
                    'quantity' => $qty,
                    'ip_address' => request()?->ip(),
                ])
                ->log("Deleted Material Usage #{$usageId} ({$materialName}, Qty: {$qty})");
        });
    }
}
