<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreEmployeeRoleRequest;
use App\Http\Requests\UpdateEmployeeRoleRequest;
use App\Models\EmployeeRole;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class EmployeeRoleController extends Controller
{
    public function index(): View
    {
        $roles = EmployeeRole::withCount('employees')->orderBy('name')->get();

        return view('employee-roles.index', compact('roles'));
    }

    public function create(): View
    {
        return view('employee-roles.create');
    }

    public function store(StoreEmployeeRoleRequest $request): RedirectResponse
    {
        $role = EmployeeRole::create($request->validated());

        return redirect()
            ->route('employee-roles.index')
            ->with('success', "Role \"{$role->name}\" created with daily rate ".number_format((float) $role->default_salary, 2).'.');
    }

    public function edit(EmployeeRole $employeeRole): View
    {
        $activeEmployeeCount = $employeeRole->employees()->active()->count();

        return view('employee-roles.edit', compact('employeeRole', 'activeEmployeeCount'));
    }

    public function update(UpdateEmployeeRoleRequest $request, EmployeeRole $employeeRole): RedirectResponse
    {
        $data = $request->validated();
        $applyMode = $data['apply_to_employees'] ?? 'new_only';
        unset($data['apply_to_employees']);

        $oldRate = round((float) $employeeRole->default_salary, 2);
        $newRate = round((float) $data['default_salary'], 2);
        $affected = 0;

        DB::transaction(function () use ($employeeRole, $data, $oldRate, $newRate, $applyMode, &$affected) {
            $employeeRole->update($data);

            if ($newRate !== $oldRate && in_array($applyMode, ['next_month', 'this_month'], true)) {
                $employees = $employeeRole->employees()->active()->get();
                $effectiveDate = today()->addMonthNoOverflow()->startOfMonth()->toDateString();

                foreach ($employees as $emp) {
                    if ($applyMode === 'next_month') {
                        $emp->update([
                            'next_basic_salary' => $newRate,
                            'next_salary_effective_from' => $effectiveDate,
                        ]);
                    } else {
                        $emp->update([
                            'basic_salary' => $newRate,
                            'next_basic_salary' => null,
                            'next_salary_effective_from' => null,
                        ]);
                    }
                    $affected++;
                }

                if ($affected > 0) {
                    activity('payroll')
                        ->performedOn($employeeRole)
                        ->event('updated')
                        ->withProperties([
                            'old_rate' => $oldRate,
                            'new_rate' => $newRate,
                            'apply_mode' => $applyMode,
                            'affected_employees' => $affected,
                            'ip_address' => request()?->ip(),
                        ])
                        ->log("Updated \"{$employeeRole->name}\" rate to ".number_format($newRate, 2)." ({$applyMode}) for {$affected} active employee(s)");
                }
            }
        });

        $message = "Role \"{$employeeRole->name}\" updated.";
        if ($affected > 0) {
            $when = $applyMode === 'next_month'
                ? 'from '.today()->addMonthNoOverflow()->startOfMonth()->format('d M Y')
                : 'immediately for this month';
            $message .= " Applied new daily rate to {$affected} active employee(s) {$when}.";
        }

        return redirect()
            ->route('employee-roles.index')
            ->with('success', $message);
    }

    public function destroy(EmployeeRole $employeeRole): RedirectResponse
    {
        if ($employeeRole->employees()->exists()) {
            return back()->with('error', 'Cannot delete a role that is assigned to employees.');
        }

        $name = $employeeRole->name;
        $employeeRole->delete();

        return redirect()
            ->route('employee-roles.index')
            ->with('success', "Role \"{$name}\" deleted.");
    }
}
