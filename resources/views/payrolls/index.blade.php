@php($money = fn ($v) => number_format((float) $v, 2))

<x-app-layout title="Monthly Payroll">
    <x-slot name="header">Daily Wage Payroll</x-slot>
    <x-slot name="subheader">Generate, preview, and pay monthly daily-wage salaries with automatic Salaries expense sync.</x-slot>

    {{-- Month selector & Generate button --}}
    <div class="card mb-6 flex flex-col gap-4 p-5 sm:flex-row sm:items-end sm:justify-between">
        <form method="GET" action="{{ route('payrolls.index') }}" class="flex flex-wrap items-end gap-3">
            <div>
                <label for="month" class="mb-1 block text-xs font-medium text-slate-500">Select Payroll Month</label>
                <input id="month" type="month" name="month" value="{{ $month }}" onchange="this.form.submit()"
                       class="rounded-lg border-slate-300 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">
            </div>
            <button type="submit" class="rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">View</button>
        </form>

        <div class="flex flex-wrap items-center gap-3">
            <form method="POST" action="{{ route('payrolls.generate') }}">
                @csrf
                <input type="hidden" name="month_year" value="{{ $month }}">
                <button type="submit" class="inline-flex items-center gap-1.5 rounded-lg bg-brand-600 px-4 py-2 text-sm font-medium text-white shadow-sm hover:bg-brand-500">
                    <x-icon name="cog" class="h-4 w-4" />
                    Generate / Recalculate {{ \Carbon\Carbon::createFromFormat('Y-m', $month)->format('M Y') }}
                </button>
            </form>

            @if ($summary['draftCount'] > 0)
                <form method="POST" action="{{ route('payrolls.bulk-pay') }}"
                      onsubmit="return confirm('Mark all {{ $summary['draftCount'] }} draft payroll(s) as Paid and sync to Salaries expenses?')">
                    @csrf
                    <input type="hidden" name="month_year" value="{{ $month }}">
                    <button type="submit" class="inline-flex items-center gap-1.5 rounded-lg bg-emerald-600 px-4 py-2 text-sm font-medium text-white shadow-sm hover:bg-emerald-500">
                        <x-icon name="banknotes" class="h-4 w-4" />
                        Pay All Drafts ({{ $summary['draftCount'] }})
                    </button>
                </form>
            @endif
        </div>
    </div>

    {{-- Summary KPIs --}}
    <div class="mb-6 grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <x-stat-card label="Employees Calculated" :value="$summary['employees']" icon="users" color="brand"
                     :hint="$summary['paidCount'].' paid · '.$summary['draftCount'].' draft'" />
        <x-stat-card label="Total Gross Wages" :value="$money($summary['totalGross'])" icon="banknotes" color="sky" />
        <x-stat-card label="Advances Deducted" :value="$money($summary['totalAdvances'])" icon="exclamation" color="amber" />
        <x-stat-card label="Total Net Payable" :value="$money($summary['totalNet'])" icon="banknotes" color="emerald" />
    </div>

    {{-- Payroll Preview / Settlement Table --}}
    <div class="card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-left text-xs font-medium uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="px-5 py-3">Employee</th>
                        <th class="px-4 py-3 text-right">Days Worked</th>
                        <th class="px-4 py-3 text-right">Paid Leaves</th>
                        <th class="px-4 py-3 text-right">Daily Rate</th>
                        <th class="px-4 py-3 text-right">Gross Salary</th>
                        <th class="px-4 py-3 text-right">Advances</th>
                        <th class="px-4 py-3 text-right">Net Payable</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-5 py-3 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 bg-white">
                    @forelse ($payrolls as $payroll)
                        <tr class="hover:bg-slate-50">
                            <td class="px-5 py-3.5">
                                <a href="{{ route('employees.show', $payroll->employee) }}" class="font-medium text-slate-900 hover:text-brand-600">
                                    {{ $payroll->employee->name }}
                                </a>
                                <p class="text-xs text-slate-400">{{ $payroll->employee->role->name }} · {{ $payroll->employee->employee_code }}</p>
                            </td>
                            <td class="px-4 py-3.5 text-right text-slate-700">
                                {{ number_format($payroll->total_days_worked, 1) }}
                                @if ((float) $payroll->half_days > 0)
                                    <span class="block text-[11px] text-slate-400">({{ (float) $payroll->present_days }}P + {{ (float) $payroll->half_days }}H)</span>
                                @endif
                            </td>
                            <td class="px-4 py-3.5 text-right text-slate-700">{{ number_format((float) $payroll->paid_leave_days, 1) }}</td>
                            <td class="px-4 py-3.5 text-right text-slate-600">{{ $money($payroll->basic_salary) }}</td>
                            <td class="px-4 py-3.5 text-right font-medium text-slate-900">{{ $money($payroll->gross_salary) }}</td>
                            <td class="px-4 py-3.5 text-right text-rose-600">{{ $money($payroll->advance_deduction) }}</td>
                            <td class="px-4 py-3.5 text-right font-bold text-slate-900">{{ $money($payroll->net_salary) }}</td>
                            <td class="px-4 py-3.5">
                                <span @class([
                                    'inline-flex rounded-full px-2.5 py-0.5 text-xs font-medium',
                                    'bg-emerald-50 text-emerald-700' => $payroll->status === \App\Enums\PayrollStatus::Paid,
                                    'bg-amber-50 text-amber-700' => $payroll->status === \App\Enums\PayrollStatus::Draft,
                                ])>{{ $payroll->status->label() }}</span>
                                @if ($payroll->payment_date)
                                    <p class="mt-0.5 text-[11px] text-slate-400">{{ $payroll->payment_date->format('d M Y') }}</p>
                                @endif
                            </td>
                            <td class="px-5 py-3.5 text-right">
                                <div class="inline-flex items-center justify-end gap-2">
                                    @if ($payroll->status === \App\Enums\PayrollStatus::Draft)
                                        <form method="POST" action="{{ route('payrolls.pay', $payroll) }}"
                                              onsubmit="return confirm('Mark {{ addslashes($payroll->employee->name) }} as Paid ({{ $money($payroll->net_salary) }})?')">
                                            @csrf
                                            <button type="submit" class="rounded-md bg-emerald-600 px-2.5 py-1 text-xs font-medium text-white hover:bg-emerald-500">
                                                Mark Paid
                                            </button>
                                        </form>
                                    @endif
                                    <a href="{{ route('payrolls.print', $payroll) }}" target="_blank" title="Print Pay Slip"
                                       class="inline-flex items-center gap-1 rounded-md border border-slate-200 bg-white px-2 py-1 text-xs font-medium text-slate-700 hover:bg-slate-50">
                                        <x-icon name="printer" class="h-3.5 w-3.5" />
                                        Slip
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="px-5 py-12 text-center text-slate-400">
                                No payroll generated for {{ \Carbon\Carbon::createFromFormat('Y-m', $month)->format('F Y') }} yet. Click <strong>Generate</strong> above to calculate salaries.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</x-app-layout>
