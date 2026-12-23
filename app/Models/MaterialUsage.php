<?php

namespace App\Models;

use App\Models\Concerns\LogsErpActivity;
use App\Models\Concerns\HasCreator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class MaterialUsage extends Model
{
    use LogsErpActivity;

    protected string $activityLogName = 'production';

    use HasCreator;

    protected $fillable = [
        'raw_material_id', 'daily_production_id', 'usage_date', 'quantity',
        'unit_cost', 'total_cost', 'purpose', 'issued_to', 'created_by',
    ];

    protected function casts(): array
    {
        return [
            'usage_date' => 'date',
            'quantity' => 'decimal:3',
            'unit_cost' => 'decimal:4',
            'total_cost' => 'decimal:2',
        ];
    }

    public function rawMaterial(): BelongsTo
    {
        return $this->belongsTo(RawMaterial::class)->withTrashed();
    }

    public function dailyProduction(): BelongsTo
    {
        return $this->belongsTo(DailyProduction::class);
    }

    public function issuedTo(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'issued_to')->withTrashed();
    }

    public function stockMovements(): MorphMany
    {
        return $this->morphMany(StockMovement::class, 'reference');
    }

    /** Usage not tied to a production batch (samples, wastage, maintenance ...). */
    public function scopeManual(Builder $query): Builder
    {
        return $query->whereNull('daily_production_id');
    }
}
