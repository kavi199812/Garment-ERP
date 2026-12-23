<?php

namespace App\Services;

use App\Enums\StockDirection;
use App\Enums\StockMovementType;
use App\Models\FinishedProduct;
use App\Models\RawMaterial;
use App\Models\StockMovement;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

class StockService
{
    /**
     * Record an immutable stock movement and update the item's cached balance atomically.
     *
     * @param  RawMaterial|FinishedProduct  $item
     */
    public function recordMovement(
        Model $item,
        StockMovementType $type,
        StockDirection $direction,
        float $quantity,
        float $unitCost = 0.0,
        ?Model $reference = null,
        ?string $movementDate = null,
        ?string $notes = null,
        bool $allowNegative = false,
    ): StockMovement {
        if ($quantity <= 0) {
            throw new InvalidArgumentException('Stock movement quantity must be greater than zero.');
        }

        return DB::transaction(function () use (
            $item,
            $type,
            $direction,
            $quantity,
            $unitCost,
            $reference,
            $movementDate,
            $notes,
            $allowNegative
        ) {
            /** @var RawMaterial|FinishedProduct $locked */
            $locked = $item->newQuery()->lockForUpdate()->findOrFail($item->getKey());

            $currentStock = (float) $locked->current_stock;
            $newStock = $direction === StockDirection::In
                ? round($currentStock + $quantity, 3)
                : round($currentStock - $quantity, 3);

            if ($newStock < 0 && ! $allowNegative) {
                throw ValidationException::withMessages([
                    'stock' => "Insufficient stock for {$locked->name} (available: {$currentStock}, requested: {$quantity}).",
                ]);
            }

            $updates = ['current_stock' => $newStock];

            if ($locked instanceof RawMaterial && $direction === StockDirection::In && $unitCost > 0 && $newStock > 0) {
                $existingValue = max(0, $currentStock) * (float) $locked->average_cost;
                $incomingValue = $quantity * $unitCost;
                $updates['average_cost'] = round(($existingValue + $incomingValue) / $newStock, 4);
            }

            $locked->forceFill($updates)->save();

            return StockMovement::create([
                'item_type' => $locked->getMorphClass(),
                'item_id' => $locked->getKey(),
                'reference_type' => $reference?->getMorphClass(),
                'reference_id' => $reference?->getKey(),
                'type' => $type,
                'direction' => $direction,
                'quantity' => round($quantity, 3),
                'unit_cost' => round($unitCost, 4),
                'balance_after' => $newStock,
                'movement_date' => $movementDate ?? today()->toDateString(),
                'notes' => $notes,
            ]);
        });
    }
}
