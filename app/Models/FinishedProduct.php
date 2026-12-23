<?php

namespace App\Models;

use App\Models\Concerns\LogsErpActivity;
use App\Enums\UnitOfMeasure;
use App\Models\Concerns\HasStockMovements;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class FinishedProduct extends Model
{
    use LogsErpActivity;

    protected string $activityLogName = 'production';

    use HasStockMovements, SoftDeletes;

    /** current_stock is intentionally NOT fillable – only StockService changes it. */
    protected $fillable = [
        'name', 'sku', 'barcode', 'category', 'size', 'color', 'unit',
        'reorder_level', 'cost_price', 'selling_price', 'description', 'is_active',
    ];

    protected function casts(): array
    {
        return [
            'unit' => UnitOfMeasure::class,
            'current_stock' => 'decimal:3',
            'reorder_level' => 'decimal:3',
            'cost_price' => 'decimal:4',
            'selling_price' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    public function productions(): HasMany
    {
        return $this->hasMany(DailyProduction::class);
    }

    public function saleItems(): HasMany
    {
        return $this->hasMany(SaleItem::class);
    }
}
