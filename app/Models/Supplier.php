<?php

namespace App\Models;

use App\Models\Concerns\LogsErpActivity;
use App\Enums\PaymentStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Supplier extends Model
{
    use LogsErpActivity;

    protected string $activityLogName = 'inventory';

    use SoftDeletes;

    protected $fillable = [
        'name', 'company_name', 'contact_person', 'phone', 'email', 'address',
        'tax_number', 'opening_balance', 'is_active', 'notes',
    ];

    protected function casts(): array
    {
        return [
            'opening_balance' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    public function purchases(): HasMany
    {
        return $this->hasMany(Purchase::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(SupplierPayment::class);
    }

    public function unpaidPurchases(): HasMany
    {
        return $this->purchases()->where('payment_status', '!=', PaymentStatus::Paid);
    }

    /** Amount we currently owe this supplier: opening + purchases − payments. */
    public function balanceDue(): float
    {
        return round(
            (float) $this->opening_balance
            + (float) $this->purchases()->sum('total_amount')
            - (float) $this->payments()->sum('amount'),
            2
        );
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }
}
