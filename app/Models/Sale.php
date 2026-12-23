<?php

namespace App\Models;

use App\Models\Concerns\LogsErpActivity;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Models\Concerns\HasCreator;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Sale extends Model
{
    use LogsErpActivity;

    protected string $activityLogName = 'sales';

    use HasCreator, SoftDeletes;

    protected $fillable = [
        'invoice_no', 'customer_id', 'sale_date', 'subtotal', 'discount', 'tax',
        'total_amount', 'paid_amount', 'change_amount', 'payment_status',
        'payment_method', 'notes', 'created_by',
    ];

    protected function casts(): array
    {
        return [
            'sale_date' => 'date',
            'subtotal' => 'decimal:2',
            'discount' => 'decimal:2',
            'tax' => 'decimal:2',
            'total_amount' => 'decimal:2',
            'paid_amount' => 'decimal:2',
            'change_amount' => 'decimal:2',
            'payment_status' => PaymentStatus::class,
            'payment_method' => PaymentMethod::class,
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class)->withTrashed()
            ->withDefault(['name' => 'Walk-in Customer']);
    }

    public function items(): HasMany
    {
        return $this->hasMany(SaleItem::class);
    }

    public function stockMovements(): MorphMany
    {
        return $this->morphMany(StockMovement::class, 'reference');
    }

    protected function dueAmount(): Attribute
    {
        return Attribute::get(fn () => max(0, round((float) $this->total_amount - (float) $this->paid_amount, 2)));
    }

    public function grossProfit(): float
    {
        return round($this->items->sum(fn (SaleItem $i) => (float) $i->total - (float) $i->unit_cost * (float) $i->quantity) - (float) $this->discount, 2);
    }
}
