<?php

namespace App\Models;

use App\Models\Concerns\LogsErpActivity;
use App\Enums\PaymentMethod;
use App\Models\Concerns\HasCreator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * @property-read Payroll|SupplierPayment|SalaryAdvance|null $reference
 */
class Expense extends Model
{
    use LogsErpActivity;

    protected string $activityLogName = 'expenses';

    use HasCreator, SoftDeletes;

    protected $fillable = [
        'expense_category_id', 'expense_date', 'amount', 'payment_method', 'title',
        'description', 'receipt_path', 'reference_type', 'reference_id', 'created_by',
    ];

    protected function casts(): array
    {
        return [
            'expense_date' => 'date',
            'amount' => 'decimal:2',
            'payment_method' => PaymentMethod::class,
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(ExpenseCategory::class, 'expense_category_id');
    }

    /** Source document for auto-synced outflows (payroll, supplier_payment, salary_advance). */
    public function reference(): MorphTo
    {
        return $this->morphTo();
    }

    /** Auto-synced rows should be edited via their source document, not directly. */
    public function isAutoSynced(): bool
    {
        return $this->reference_type !== null && $this->reference_type !== 'manual';
    }

    public function sourceLabel(): string
    {
        return match ($this->reference_type) {
            'payroll' => 'Auto: Payroll',
            'supplier_payment' => 'Auto: Supplier Payment',
            'salary_advance' => 'Auto: Salary Advance',
            default => 'Manual',
        };
    }

    public function scopeManual(Builder $query): Builder
    {
        return $query->where(function (Builder $q) {
            $q->whereNull('reference_type')->orWhere('reference_type', 'manual');
        });
    }

    public function scopeAutoSynced(Builder $query): Builder
    {
        return $query->whereNotNull('reference_type')->where('reference_type', '!=', 'manual');
    }

    public function scopeForPeriod(Builder $query, string $from, string $to): Builder
    {
        return $query->whereBetween('expense_date', [$from, $to]);
    }
}
