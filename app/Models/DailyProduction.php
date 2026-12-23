<?php

namespace App\Models;

use App\Models\Concerns\LogsErpActivity;
use App\Models\Concerns\HasCreator;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class DailyProduction extends Model
{
    use LogsErpActivity;

    protected string $activityLogName = 'production';

    use HasCreator;

    protected $fillable = [
        'batch_no', 'production_date', 'finished_product_id', 'quantity',
        'rejected_quantity', 'unit_cost', 'supervisor_id', 'notes', 'created_by',
    ];

    protected function casts(): array
    {
        return [
            'production_date' => 'date',
            'quantity' => 'decimal:3',
            'rejected_quantity' => 'decimal:3',
            'unit_cost' => 'decimal:4',
        ];
    }

    public function finishedProduct(): BelongsTo
    {
        return $this->belongsTo(FinishedProduct::class)->withTrashed();
    }

    public function supervisor(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'supervisor_id')->withTrashed();
    }

    public function materialUsages(): HasMany
    {
        return $this->hasMany(MaterialUsage::class);
    }

    public function stockMovements(): MorphMany
    {
        return $this->morphMany(StockMovement::class, 'reference');
    }
}
