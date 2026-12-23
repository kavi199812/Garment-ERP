<?php

namespace App\Models;

use App\Enums\StockDirection;
use App\Enums\StockMovementType;
use App\Models\Concerns\HasCreator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use LogicException;

/**
 * Immutable stock ledger row.
 *
 * @property-read RawMaterial|FinishedProduct $item
 * @property-read Purchase|DailyProduction|MaterialUsage|Sale|null $reference
 */
class StockMovement extends Model
{
    use HasCreator;

    protected $fillable = [
        'item_type', 'item_id', 'reference_type', 'reference_id', 'type', 'direction',
        'quantity', 'unit_cost', 'balance_after', 'movement_date', 'notes', 'created_by',
    ];

    protected function casts(): array
    {
        return [
            'type' => StockMovementType::class,
            'direction' => StockDirection::class,
            'quantity' => 'decimal:3',
            'unit_cost' => 'decimal:4',
            'balance_after' => 'decimal:3',
            'movement_date' => 'date',
        ];
    }

    protected static function booted(): void
    {
        // Ledger integrity: movements are append-only. Reverse with an opposite movement instead.
        static::updating(fn () => throw new LogicException('Stock movements are immutable.'));
        static::deleting(fn () => throw new LogicException('Stock movements cannot be deleted.'));
    }

    /** The stock item that moved (RawMaterial or FinishedProduct). */
    public function item(): MorphTo
    {
        return $this->morphTo()->withTrashed();
    }

    /** The source document (Purchase, DailyProduction, MaterialUsage, Sale) – null for manual adjustments. */
    public function reference(): MorphTo
    {
        return $this->morphTo();
    }

    public function signedQuantity(): float
    {
        return $this->direction === StockDirection::In ? (float) $this->quantity : -(float) $this->quantity;
    }

    public function scopeIn(Builder $query): Builder
    {
        return $query->where('direction', StockDirection::In);
    }

    public function scopeOut(Builder $query): Builder
    {
        return $query->where('direction', StockDirection::Out);
    }

    public function scopeForItem(Builder $query, Model $item): Builder
    {
        return $query->where('item_type', $item->getMorphClass())->where('item_id', $item->getKey());
    }
}
