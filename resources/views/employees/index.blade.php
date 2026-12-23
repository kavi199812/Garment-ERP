<x-app-layout title="Employees">
    <x-slot name="header">Employees</x-slot>
    <x-slot name="subheader">Manage factory staff, biometric IDs, designations, and attendance profiles.</x-slot>

    <x-slot name="actions">
        @can('employees.manage')
            <a href="{{ route('employee-roles.index') }}"
               class="inline-flex items-center gap-1.5 rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm font-medium text-slate-700 shadow-sm hover:bg-slate-50">
                Roles &amp; Rates
            </a>
            <a href="{{ route('employees.create') }}"
               class="inline-flex items-center gap-1.5 rounded-lg bg-brand-600 px-3.5 py-2 text-sm font-medium text-white shadow-sm hover:bg-brand-500">
                <x-icon name="plus" class="h-4 w-4" />
                Add Employee
            </a>
        @endcan
    </x-slot>

    {{-- Filters --}}
    <form method="GET" action="{{ route('employees.index') }}" class="card mb-6 p-4">
        <div class="grid grid-cols-1 gap-3 sm:grid-cols-4">
            <div class="sm:col-span-2">
                <input type="text" name="search" value="{{ $search }}" placeholder="Search by name, code, biometric ID, phone, or NIC..."
                       class="w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">
            </div>
            <div>
                <select name="employee_role_id" class="w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">
                    <option value="">All Roles</option>
                    @foreach ($roles as $r)
                        <option value="{{ $r->id }}" @selected($roleId == $r->id)>{{ $r->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="flex items-center gap-2">
                <select name="status" class="w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">
                    <option value="">All Statuses</option>
                    @foreach ($statuses as $val => $label)
                        <option value="{{ $val }}" @selected($status === $val)>{{ $label }}</option>
                    @endforeach
                </select>
                <button type="submit" class="shrink-0 rounded-lg bg-slate-900 px-3.5 py-2 text-sm font-medium text-white hover:bg-slate-800">Go</button>
            </div>
        </div>
    </form>

    {{-- Table --}}
    <div class="card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-left text-xs font-medium uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="px-5 py-3">Employee</th>
                        <th class="px-5 py-3">Biometric ID</th>
                        <th class="px-5 py-3">Role</th>
                        <th class="px-5 py-3">Phone</th>
                        @can('payroll.view')
                            <th class="px-5 py-3 text-right">Daily Rate</th>
                        @endcan
                        <th class="px-5 py-3">Status</th>
                        <th class="px-5 py-3 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 bg-white">
                    @forelse ($employees as $emp)
                        <tr class="hover:bg-slate-50">
                            <td class="px-5 py-3.5">
                                <a href="{{ route('employees.show', $emp) }}" class="font-medium text-slate-900 hover:text-brand-600">
                                    {{ $emp->name }}
                                </a>
                                <p class="font-mono text-xs text-slate-400">{{ $emp->employee_code }}</p>
                            </td>
                            <td class="px-5 py-3.5 font-mono text-xs text-slate-700">{{ $emp->biometric_id ?: '—' }}</td>
                            <td class="px-5 py-3.5 text-slate-700">{{ $emp->role->name }}</td>
                            <td class="px-5 py-3.5 text-slate-600">{{ $emp->phone ?: '—' }}</td>
                            @can('payroll.view')
                                <td class="px-5 py-3.5 text-right font-semibold text-slate-900">
                                    {{ number_format((float) $emp->basic_salary, 2) }}
                                    @if ($emp->hasScheduledRateChange())
                                        <span class="block text-[11px] font-medium text-amber-700">
                                            Next: {{ number_format((float) $emp->next_basic_salary, 2) }} ({{ $emp->next_salary_effective_from->format('d M') }})
                                        </span>
                                    @endif
                                </td>
                            @endcan
                            <td class="px-5 py-3.5">
                                <span @class([
                                    'inline-flex rounded-full px-2 py-0.5 text-xs font-medium',
                                    'bg-emerald-50 text-emerald-700' => $emp->status === \App\Enums\EmployeeStatus::Active,
                                    'bg-amber-50 text-amber-700' => $emp->status === \App\Enums\EmployeeStatus::OnLeave,
                                    'bg-slate-100 text-slate-600' => in_array($emp->status, [\App\Enums\EmployeeStatus::Resigned, \App\Enums\EmployeeStatus::Terminated]),
                                ])>{{ $emp->status->label() }}</span>
                            </td>
                            <td class="px-5 py-3.5 text-right">
                                <div class="inline-flex items-center justify-end gap-1.5">
                                    <a href="{{ route('employees.show', $emp) }}" title="View Profile"
                                       class="rounded-md p-1.5 text-slate-500 hover:bg-slate-100 hover:text-brand-600">
                                        <x-icon name="eye" class="h-4 w-4" />
                                    </a>
                                    @can('employees.manage')
                                        <a href="{{ route('employees.edit', $emp) }}" title="Edit"
                                           class="rounded-md p-1.5 text-slate-500 hover:bg-slate-100 hover:text-brand-600">
                                            <x-icon name="pencil" class="h-4 w-4" />
                                        </a>
                                        <form method="POST" action="{{ route('employees.destroy', $emp) }}"
                                              onsubmit="return confirm('Archive employee {{ addslashes($emp->name) }}?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" title="Archive" class="rounded-md p-1.5 text-slate-500 hover:bg-rose-50 hover:text-rose-600">
                                                <x-icon name="trash" class="h-4 w-4" />
                                            </button>
                                        </form>
                                    @endcan
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-5 py-12 text-center text-slate-400">No employees found.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($employees->hasPages())
            <div class="border-t border-slate-200 px-5 py-3">{{ $employees->links() }}</div>
        @endif
    </div>
</x-app-layout>
