<?php

namespace App\Models;

use App\Models\Concerns\LogsErpActivity;
use App\Enums\PaymentMethod;
use App\Models\Concerns\HasCreator;
use App\Models\Concerns\SyncsToExpenses;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SupplierPayment extends Model
{
    use LogsErpActivity;

    protected string $activityLogName = 'inventory';

    use HasCreator, SyncsToExpenses;

    protected $fillable = [
        'supplier_id', 'purchase_id', 'payment_date', 'amount',
        'payment_method', 'transaction_ref', 'notes', 'created_by',
    ];

    protected function casts(): array
    {
        return [
            'payment_date' => 'date',
            'amount' => 'decimal:2',
            'payment_method' => PaymentMethod::class,
        ];
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class)->withTrashed();
    }

    public function purchase(): BelongsTo
    {
        return $this->belongsTo(Purchase::class)->withTrashed();
    }
}
