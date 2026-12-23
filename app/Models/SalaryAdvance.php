<?php

namespace App\Models;

use App\Models\Concerns\LogsErpActivity;
use App\Enums\PaymentMethod;
use App\Enums\SalaryAdvanceStatus;
use App\Models\Concerns\HasCreator;
use App\Models\Concerns\SyncsToExpenses;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class SalaryAdvance extends Model
{
    use LogsErpActivity;

    protected string $activityLogName = 'payroll';

    use HasCreator, SyncsToExpenses;

    protected $fillable = [
        'employee_id', 'advance_date', 'amount', 'recovered_amount',
        'installment_amount', 'payment_method', 'status', 'reason',
        'approved_by', 'approved_at', 'created_by',
    ];

    protected function casts(): array
    {
        return [
            'advance_date' => 'date',
            'approved_at' => 'datetime',
            'amount' => 'decimal:2',
            'recovered_amount' => 'decimal:2',
            'installment_amount' => 'decimal:2',
            'payment_method' => PaymentMethod::class,
            'status' => SalaryAdvanceStatus::class,
        ];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    /** Payrolls in which (part of) this advance was recovered. */
    public function payrolls(): BelongsToMany
    {
        return $this->belongsToMany(Payroll::class, 'payroll_advance_deductions')
            ->withPivot('amount')
            ->withTimestamps();
    }

    protected function balance(): Attribute
    {
        return Attribute::get(fn () => round((float) $this->amount - (float) $this->recovered_amount, 2));
    }
}
