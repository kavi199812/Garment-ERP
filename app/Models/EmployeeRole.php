<?php

namespace App\Models;

use App\Models\Concerns\LogsErpActivity;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Factory job designation (Helper, Cutter, Machine Operator, Supervisor).
 * Not related to Spatie access roles.
 */
class EmployeeRole extends Model
{
    use LogsErpActivity;

    protected string $activityLogName = 'payroll';

    protected $fillable = ['name', 'description', 'default_salary', 'is_active'];

    protected function casts(): array
    {
        return [
            'default_salary' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    public function employees(): HasMany
    {
        return $this->hasMany(Employee::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }
}
