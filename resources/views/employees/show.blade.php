@php($money = fn ($v) => number_format((float) $v, 2))

<x-app-layout :title="$employee->name">
    <x-slot name="header">{{ $employee->name }}</x-slot>
    <x-slot name="subheader">
        {{ $employee->role->name }} · Code: {{ $employee->employee_code }} · Biometric ID: {{ $employee->biometric_id ?: 'Unassigned' }}
    </x-slot>

    <x-slot name="actions">
        <a href="{{ route('employees.index') }}" class="inline-flex items-center gap-1.5 rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">
            <x-icon name="arrow-left" class="h-4 w-4" />
            Employees
        </a>
        @can('employees.manage')
            <a href="{{ route('employees.edit', $employee) }}" class="inline-flex items-center gap-1.5 rounded-lg bg-brand-600 px-3.5 py-2 text-sm font-medium text-white shadow-sm hover:bg-brand-500">
                <x-icon name="pencil" class="h-4 w-4" />
                Edit Profile
            </a>
        @endcan
    </x-slot>

    {{-- Current Month Attendance KPIs --}}
    <div class="grid grid-cols-2 gap-4 sm:grid-cols-4">
        <x-stat-card label="Present ({{ now()->format('M') }})" :value="$attendanceSummary['present'].' d'" icon="users" color="emerald"
                     :hint="'Half days: '.$attendanceSummary['half_day']" />
        <x-stat-card label="Absent ({{ now()->format('M') }})" :value="$attendanceSummary['absent'].' d'" icon="exclamation" color="rose" />
        <x-stat-card label="Paid / Unpaid Leaves" :value="$attendanceSummary['paid_leave'].' / '.$attendanceSummary['unpaid_leave']" icon="clock" color="amber" />
        @if ($canViewFinancials)
            <x-stat-card label="Daily Wage Rate" :value="$money($employee->basic_salary)" icon="banknotes" color="brand"
                         :hint="$employee->hasScheduledRateChange() ? 'Next: '.$money($employee->next_basic_salary).' from '.$employee->next_salary_effective_from->format('d M Y') : 'Joined '.$employee->joining_date->format('d M Y')" />
        @else
            <x-stat-card label="Join Date" :value="$employee->joining_date->format('d M Y')" icon="clock" color="sky"
                         :hint="'Status: '.$employee->status->label()" />
        @endif
    </div>

    {{-- Profile Info + Leave History --}}
    <div class="mt-6 grid grid-cols-1 gap-6 lg:grid-cols-3">
        <div class="card p-5 text-sm">
            <h2 class="font-semibold text-slate-900">Employee Details</h2>
            <dl class="mt-4 space-y-2.5 text-slate-600">
                <div class="flex justify-between"><dt class="text-slate-400">Status</dt><dd class="font-medium text-slate-800">{{ $employee->status->label() }}</dd></div>
                <div class="flex justify-between"><dt class="text-slate-400">Phone</dt><dd>{{ $employee->phone ?: '—' }}</dd></div>
                <div class="flex justify-between"><dt class="text-slate-400">NIC</dt><dd>{{ $employee->national_id ?: '—' }}</dd></div>
                <div class="flex justify-between"><dt class="text-slate-400">Biometric ID</dt><dd class="font-mono">{{ $employee->biometric_id ?: '—' }}</dd></div>
                <div class="flex justify-between"><dt class="text-slate-400">Joined</dt><dd>{{ $employee->joining_date->format('d M Y') }}</dd></div>
            </dl>
            @if ($employee->address)
                <p class="mt-3 border-t border-slate-100 pt-3 text-xs text-slate-500">{{ $employee->address }}</p>
            @endif
        </div>

        <div class="card overflow-hidden lg:col-span-2">
            <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4">
                <h2 class="font-semibold text-slate-900">Recent Leave History</h2>
                @can('leaves.manage')
                    <a href="{{ route('leaves.index', ['employee_id' => $employee->id]) }}" class="text-xs font-medium text-brand-600 hover:text-brand-500">Manage Leaves</a>
                @endcan
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-100 text-sm">
                    <thead class="bg-slate-50 text-left text-xs font-medium uppercase tracking-wider text-slate-500">
                        <tr>
                            <th class="px-5 py-2.5">Date</th>
                            <th class="px-5 py-2.5">Leave Type</th>
                            <th class="px-5 py-2.5">Remarks</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($leaves as $leave)
                            <tr>
                                <td class="px-5 py-2.5 text-slate-700">{{ $leave->attendance_date->format('d M Y') }}</td>
                                <td class="px-5 py-2.5">
                                    <span @class([
                                        'inline-flex rounded-full px-2 py-0.5 text-xs font-medium',
                                        'bg-sky-50 text-sky-700' => $leave->status === \App\Enums\AttendanceStatus::PaidLeave,
                                        'bg-amber-50 text-amber-700' => $leave->status === \App\Enums\AttendanceStatus::UnpaidLeave,
                                    ])>{{ $leave->status->label() }}</span>
                                </td>
                                <td class="px-5 py-2.5 text-slate-600">{{ $leave->remarks ?: '—' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="3" class="px-5 py-8 text-center text-slate-400">No leaves recorded.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    {{-- Admin-only Financials: Advances & Past Pay Slips --}}
    @if ($canViewFinancials)
        <div class="mt-6 grid grid-cols-1 gap-6 lg:grid-cols-2">
            {{-- Salary Advances --}}
            <div class="card overflow-hidden">
                <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4">
                    <h2 class="font-semibold text-slate-900">Salary Advances Taken</h2>
                    <a href="{{ route('advances.index', ['employee_id' => $employee->id]) }}" class="text-xs font-medium text-brand-600 hover:text-brand-500">All Advances</a>
                </div>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-100 text-sm">
                        <thead class="bg-slate-50 text-left text-xs font-medium uppercase tracking-wider text-slate-500">
                            <tr>
                                <th class="px-5 py-2.5">Date</th>
                                <th class="px-5 py-2.5">Reason</th>
                                <th class="px-5 py-2.5">Status</th>
                                <th class="px-5 py-2.5 text-right">Amount</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse ($advances as $adv)
                                <tr>
                                    <td class="px-5 py-2.5 text-slate-700">{{ $adv->advance_date->format('d M Y') }}</td>
                                    <td class="px-5 py-2.5 text-slate-600">{{ $adv->reason ?: '—' }}</td>
                                    <td class="px-5 py-2.5 text-xs text-slate-500">{{ $adv->status->label() }}</td>
                                    <td class="px-5 py-2.5 text-right font-semibold text-rose-600">{{ $money($adv->amount) }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="4" class="px-5 py-8 text-center text-slate-400">No advances recorded.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            {{-- Past Pay Slips --}}
            <div class="card overflow-hidden">
                <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4">
                    <h2 class="font-semibold text-slate-900">Past Pay Slips</h2>
                    <a href="{{ route('payrolls.index') }}" class="text-xs font-medium text-brand-600 hover:text-brand-500">Payroll</a>
                </div>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-100 text-sm">
                        <thead class="bg-slate-50 text-left text-xs font-medium uppercase tracking-wider text-slate-500">
                            <tr>
                                <th class="px-5 py-2.5">Month</th>
                                <th class="px-5 py-2.5 text-right">Net Salary</th>
                                <th class="px-5 py-2.5">Status</th>
                                <th class="px-5 py-2.5 text-right">Slip</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse ($payrolls as $pay)
                                <tr>
                                    <td class="px-5 py-2.5 font-medium text-slate-800">{{ $pay->period_start->format('M Y') }}</td>
                                    <td class="px-5 py-2.5 text-right font-semibold text-slate-900">{{ $money($pay->net_salary) }}</td>
                                    <td class="px-5 py-2.5">
                                        <span @class([
                                            'inline-flex rounded-full px-2 py-0.5 text-xs font-medium',
                                            'bg-emerald-50 text-emerald-700' => $pay->status === \App\Enums\PayrollStatus::Paid,
                                            'bg-amber-50 text-amber-700' => $pay->status === \App\Enums\PayrollStatus::Draft,
                                        ])>{{ $pay->status->label() }}</span>
                                    </td>
                                    <td class="px-5 py-2.5 text-right">
                                        <a href="{{ route('payrolls.print', $pay) }}" target="_blank" class="text-xs font-medium text-brand-600 hover:underline">Print</a>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="4" class="px-5 py-8 text-center text-slate-400">No pay slips generated yet.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    @endif
</x-app-layout>
