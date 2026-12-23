<?php

namespace App\Models;

use App\Models\Concerns\LogsErpActivity;
use App\Enums\UnitOfMeasure;
use App\Models\Concerns\HasStockMovements;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class RawMaterial extends Model
{
    use LogsErpActivity;

    protected string $activityLogName = 'inventory';

    use HasStockMovements, SoftDeletes;

    /** current_stock / average_cost are intentionally NOT fillable – only StockService changes them. */
    protected $fillable = [
        'name', 'sku', 'category', 'color', 'unit', 'reorder_level', 'description', 'is_active',
    ];

    protected function casts(): array
    {
        return [
            'unit' => UnitOfMeasure::class,
            'current_stock' => 'decimal:3',
            'reorder_level' => 'decimal:3',
            'average_cost' => 'decimal:4',
            'is_active' => 'boolean',
        ];
    }

    public function purchaseItems(): HasMany
    {
        return $this->hasMany(PurchaseItem::class);
    }

    public function usages(): HasMany
    {
        return $this->hasMany(MaterialUsage::class);
    }

    public function stockValue(): float
    {
        return round((float) $this->current_stock * (float) $this->average_cost, 2);
    }
}
