<?php

namespace App\Models;

use App\Models\Concerns\LogsErpActivity;
use App\Enums\EmployeeStatus;
use App\Enums\SalaryAdvanceStatus;
use App\Enums\SalaryType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Employee extends Model
{
    use LogsErpActivity;

    protected string $activityLogName = 'payroll';

    use SoftDeletes;

    protected $fillable = [
        'employee_code', 'biometric_id', 'employee_role_id', 'user_id',
        'name', 'father_name', 'national_id', 'gender', 'date_of_birth',
        'phone', 'emergency_contact', 'address', 'photo_path',
        'joining_date', 'leaving_date', 'salary_type', 'basic_salary',
        'next_basic_salary', 'next_salary_effective_from',
        'overtime_rate', 'paid_leaves_per_year', 'bank_name', 'bank_account_no',
        'status', 'notes',
    ];

    protected function casts(): array
    {
        return [
            'date_of_birth' => 'date',
            'joining_date' => 'date',
            'leaving_date' => 'date',
            'next_salary_effective_from' => 'date',
            'salary_type' => SalaryType::class,
            'status' => EmployeeStatus::class,
            'basic_salary' => 'decimal:2',
            'next_basic_salary' => 'decimal:2',
            'overtime_rate' => 'decimal:2',
            'paid_leaves_per_year' => 'integer',
        ];
    }

    // ── Relationships ──────────────────────────────────────────

    public function role(): BelongsTo
    {
        return $this->belongsTo(EmployeeRole::class, 'employee_role_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function attendances(): HasMany
    {
        return $this->hasMany(Attendance::class);
    }

    public function salaryAdvances(): HasMany
    {
        return $this->hasMany(SalaryAdvance::class);
    }

    public function payrolls(): HasMany
    {
        return $this->hasMany(Payroll::class);
    }

    public function supervisedProductions(): HasMany
    {
        return $this->hasMany(DailyProduction::class, 'supervisor_id');
    }

    public function materialIssues(): HasMany
    {
        return $this->hasMany(MaterialUsage::class, 'issued_to');
    }

    // ── Scopes & helpers ───────────────────────────────────────

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', EmployeeStatus::Active);
    }

    /** Advances approved but not yet fully recovered through payroll. */
    public function outstandingAdvances(): HasMany
    {
        return $this->salaryAdvances()->whereIn('status', [
            SalaryAdvanceStatus::Approved,
            SalaryAdvanceStatus::PartiallyRecovered,
        ]);
    }

    public function outstandingAdvanceBalance(): float
    {
        return (float) $this->outstandingAdvances()->sum('amount')
            - (float) $this->outstandingAdvances()->sum('recovered_amount');
    }

    public function hasScheduledRateChange(): bool
    {
        return $this->next_basic_salary !== null && $this->next_salary_effective_from !== null;
    }

    /**
     * Returns the daily wage rate applicable for the given payroll month start date.
     */
    public function effectiveDailyRateForMonth(\Carbon\Carbon $periodStart): float
    {
        if ($this->hasScheduledRateChange() && $periodStart->gte($this->next_salary_effective_from)) {
            return round((float) $this->next_basic_salary, 2);
        }

        return round((float) $this->basic_salary, 2);
    }
}
