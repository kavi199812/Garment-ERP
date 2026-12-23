<?php

namespace App\Models\Concerns;

use App\Models\StockMovement;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\MorphMany;

/**
 * For stock-keeping items (RawMaterial, FinishedProduct).
 *
 * `current_stock` is a cached balance. It must only be changed through the
 * StockService (Phase 2) inside a DB::transaction() together with a StockMovement row.
 */
trait HasStockMovements
{
    public function stockMovements(): MorphMany
    {
        return $this->morphMany(StockMovement::class, 'item')->latest('movement_date')->latest('id');
    }

    public function isLowStock(): bool
    {
        return (float) $this->current_stock <= (float) $this->reorder_level;
    }

    public function scopeLowStock(Builder $query): Builder
    {
        return $query->whereColumn('current_stock', '<=', 'reorder_level');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }
}
