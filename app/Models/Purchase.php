<?php

namespace App\Models;

use App\Models\Concerns\LogsErpActivity;
use App\Enums\PaymentStatus;
use App\Models\Concerns\HasCreator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Purchase extends Model
{
    use LogsErpActivity;

    protected string $activityLogName = 'inventory';

    use HasCreator, SoftDeletes;

    protected $fillable = [
        'reference_no', 'supplier_id', 'supplier_invoice_no', 'purchase_date',
        'subtotal', 'discount', 'tax', 'shipping_cost', 'total_amount',
        'paid_amount', 'payment_status', 'due_date', 'notes', 'created_by',
    ];

    protected function casts(): array
    {
        return [
            'purchase_date' => 'date',
            'due_date' => 'date',
            'subtotal' => 'decimal:2',
            'discount' => 'decimal:2',
            'tax' => 'decimal:2',
            'shipping_cost' => 'decimal:2',
            'total_amount' => 'decimal:2',
            'paid_amount' => 'decimal:2',
            'payment_status' => PaymentStatus::class,
        ];
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class)->withTrashed();
    }

    public function items(): HasMany
    {
        return $this->hasMany(PurchaseItem::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(SupplierPayment::class);
    }

    public function stockMovements(): MorphMany
    {
        return $this->morphMany(StockMovement::class, 'reference');
    }

    protected function dueAmount(): Attribute
    {
        return Attribute::get(fn () => round((float) $this->total_amount - (float) $this->paid_amount, 2));
    }

    public function scopeWithDues(Builder $query): Builder
    {
        return $query->where('payment_status', '!=', PaymentStatus::Paid);
    }
}
