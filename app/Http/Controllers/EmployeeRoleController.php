<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreEmployeeRoleRequest;
use App\Http\Requests\UpdateEmployeeRoleRequest;
use App\Models\EmployeeRole;
use Illuminate\Http\RedirectResponse;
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
        return view('employee-roles.edit', compact('employeeRole'));
    }

    public function update(UpdateEmployeeRoleRequest $request, EmployeeRole $employeeRole): RedirectResponse
    {
        $employeeRole->update($request->validated());

        return redirect()
            ->route('employee-roles.index')
            ->with('success', "Role \"{$employeeRole->name}\" updated.");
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
