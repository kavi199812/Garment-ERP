<x-app-layout title="Employee Leaves">
    <x-slot name="header">Employee Leaves</x-slot>
    <x-slot name="subheader">Record paid or unpaid leave for single or multiple dates directly into attendance.</x-slot>

    <div class="grid grid-cols-1 gap-6 xl:grid-cols-3">
        {{-- Left: Mark Leave Form --}}
        <form method="POST" action="{{ route('leaves.store') }}" class="card h-fit p-5 space-y-4">
            @csrf
            <h2 class="text-base font-semibold text-slate-900">Mark Leave</h2>

            <div>
                <x-input-label for="employee_id" :value="__('Employee *')" />
                <select id="employee_id" name="employee_id" required class="mt-1 block w-full rounded-md border-slate-300 shadow-sm focus:border-brand-500 focus:ring-brand-500 sm:text-sm">
                    <option value="">Select employee...</option>
                    @foreach ($employees as $emp)
                        <option value="{{ $emp->id }}" @selected(old('employee_id', $employeeId) == $emp->id)>{{ $emp->name }} ({{ $emp->employee_code }})</option>
                    @endforeach
                </select>
                <x-input-error :messages="$errors->get('employee_id')" class="mt-1" />
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <x-input-label for="start_date" :value="__('Start Date *')" />
                    <x-text-input id="start_date" name="start_date" type="date" class="mt-1 block w-full" :value="old('start_date', today()->toDateString())" required />
                    <x-input-error :messages="$errors->get('start_date')" class="mt-1" />
                </div>
                <div>
                    <x-input-label for="end_date" :value="__('End Date *')" />
                    <x-text-input id="end_date" name="end_date" type="date" class="mt-1 block w-full" :value="old('end_date', today()->toDateString())" required />
                    <x-input-error :messages="$errors->get('end_date')" class="mt-1" />
                </div>
            </div>

            <div>
                <x-input-label for="status" :value="__('Leave Type *')" />
                <select id="status" name="status" required class="mt-1 block w-full rounded-md border-slate-300 shadow-sm focus:border-brand-500 focus:ring-brand-500 sm:text-sm">
                    <option value="paid_leave" @selected(old('status') === 'paid_leave')>Paid Leave (Included in Payroll)</option>
                    <option value="unpaid_leave" @selected(old('status', 'unpaid_leave') === 'unpaid_leave')>Unpaid Leave</option>
                </select>
                <x-input-error :messages="$errors->get('status')" class="mt-1" />
            </div>

            <div>
                <x-input-label for="remarks" :value="__('Reason / Remarks')" />
                <x-text-input id="remarks" name="remarks" type="text" class="mt-1 block w-full" :value="old('remarks')" placeholder="Optional reason" />
            </div>

            <x-primary-button class="w-full justify-center">Save Leave</x-primary-button>
        </form>

        {{-- Right: Filter + Leaves Table --}}
        <div class="space-y-4 xl:col-span-2">
            <form method="GET" action="{{ route('leaves.index') }}" class="card flex flex-wrap items-end gap-3 p-4">
                <div class="min-w-[180px] flex-1">
                    <label class="mb-1 block text-xs font-medium text-slate-500">Employee</label>
                    <select name="employee_id" class="w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">
                        <option value="">All Employees</option>
                        @foreach ($employees as $emp)
                            <option value="{{ $emp->id }}" @selected($employeeId == $emp->id)>{{ $emp->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="mb-1 block text-xs font-medium text-slate-500">Month</label>
                    <input type="month" name="month" value="{{ $month }}" class="rounded-lg border-slate-300 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">
                </div>
                <button type="submit" class="rounded-lg bg-slate-900 px-4 py-2 text-sm font-medium text-white hover:bg-slate-800">Filter</button>
            </form>

            <div class="card overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 text-sm">
                        <thead class="bg-slate-50 text-left text-xs font-medium uppercase tracking-wider text-slate-500">
                            <tr>
                                <th class="px-5 py-3">Date</th>
                                <th class="px-5 py-3">Employee</th>
                                <th class="px-5 py-3">Type</th>
                                <th class="px-5 py-3">Remarks</th>
                                <th class="px-5 py-3 text-right">Action</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 bg-white">
                            @forelse ($leaves as $leave)
                                <tr class="hover:bg-slate-50">
                                    <td class="px-5 py-3 text-slate-700">{{ $leave->attendance_date->format('d M Y') }}</td>
                                    <td class="px-5 py-3 font-medium text-slate-900">{{ $leave->employee->name }}</td>
                                    <td class="px-5 py-3">
                                        <span @class([
                                            'inline-flex rounded-full px-2 py-0.5 text-xs font-medium',
                                            'bg-sky-50 text-sky-700' => $leave->status === \App\Enums\AttendanceStatus::PaidLeave,
                                            'bg-amber-50 text-amber-700' => $leave->status === \App\Enums\AttendanceStatus::UnpaidLeave,
                                        ])>{{ $leave->status->label() }}</span>
                                    </td>
                                    <td class="px-5 py-3 text-slate-600">{{ $leave->remarks ?: '—' }}</td>
                                    <td class="px-5 py-3 text-right">
                                        <form method="POST" action="{{ route('leaves.destroy', $leave) }}" onsubmit="return confirm('Remove this leave entry?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="text-xs font-medium text-rose-600 hover:text-rose-500">Remove</button>
                                        </form>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="px-5 py-10 text-center text-slate-400">No leaves recorded for this period.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                @if ($leaves->hasPages())
                    <div class="border-t border-slate-200 px-5 py-3">{{ $leaves->links() }}</div>
                @endif
            </div>
        </div>
    </div>
</x-app-layout>
