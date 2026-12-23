<?php

namespace App\Models;

use App\Models\Concerns\LogsErpActivity;
use App\Enums\PaymentStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Customer extends Model
{
    use LogsErpActivity;

    protected string $activityLogName = 'sales';

    use SoftDeletes;

    protected $fillable = [
        'name', 'company_name', 'phone', 'email', 'address', 'tax_number',
        'opening_balance', 'credit_limit', 'is_active', 'notes',
    ];

    protected function casts(): array
    {
        return [
            'opening_balance' => 'decimal:2',
            'credit_limit' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    public function sales(): HasMany
    {
        return $this->hasMany(Sale::class);
    }

    public function unpaidSales(): HasMany
    {
        return $this->sales()->where('payment_status', '!=', PaymentStatus::Paid);
    }

    /** Amount the customer currently owes us. */
    public function balanceDue(): float
    {
        return round(
            (float) $this->opening_balance
            + (float) $this->sales()->sum('total_amount')
            - (float) $this->sales()->sum('paid_amount'),
            2
        );
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }
}
