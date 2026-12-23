@php($money = fn ($v) => number_format((float) $v, 2))

<x-app-layout title="Attendance & Payroll Summary">
    <x-slot name="header">Attendance &amp; Payroll Summary</x-slot>
    <x-slot name="subheader">Month: {{ \Carbon\Carbon::createFromFormat('Y-m', $month)->format('F Y') }}</x-slot>

    <x-slot name="actions">
        <a href="{{ route('reports.index') }}" class="rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">Reports</a>
        <a href="{{ route('reports.attendance-payroll', ['month' => $month, 'export' => 'csv']) }}" class="rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">Export CSV</a>
        <button type="button" onclick="window.print()" class="rounded-lg bg-slate-900 px-3.5 py-2 text-sm font-medium text-white hover:bg-slate-800">Print</button>
    </x-slot>

    <form method="GET" action="{{ route('reports.attendance-payroll') }}" class="card mb-6 flex items-end gap-3 p-4 print:hidden">
        <div><label class="mb-1 block text-xs text-slate-500">Month</label><input type="month" name="month" value="{{ $month }}" class="rounded-lg border-slate-300 text-sm"></div>
        <button type="submit" class="rounded-lg bg-slate-900 px-4 py-2 text-sm font-medium text-white hover:bg-slate-800">Apply</button>
    </form>

    <div class="mb-6 grid grid-cols-1 gap-4 sm:grid-cols-4">
        <x-stat-card label="Active Staff" :value="$totals['employees']" icon="users" color="brand" />
        <x-stat-card label="Total Gross" :value="$money($totals['gross'])" icon="banknotes" color="sky" />
        <x-stat-card label="Total Advances" :value="$money($totals['advances'])" icon="exclamation" color="amber" />
        <x-stat-card label="Total Net Paid" :value="$money($totals['paid'])" icon="banknotes" color="emerald" :hint="'Total Net: '.$money($totals['net'])" />
    </div>

    <div class="card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-left text-xs font-medium uppercase text-slate-500">
                    <tr>
                        <th class="px-4 py-3">Employee</th>
                        <th class="px-3 py-3 text-right">P / H / A</th>
                        <th class="px-3 py-3 text-right">PL / UL</th>
                        <th class="px-3 py-3 text-right">Advances</th>
                        <th class="px-3 py-3 text-right">Gross</th>
                        <th class="px-3 py-3 text-right">Net</th>
                        <th class="px-4 py-3">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 bg-white">
                    @foreach ($rows as $row)
                        <tr>
                            <td class="px-4 py-2.5">
                                <p class="font-medium text-slate-900">{{ $row->employee->name }}</p>
                                <p class="text-xs text-slate-400">{{ $row->employee->role->name }}</p>
                            </td>
                            <td class="px-3 py-2.5 text-right text-slate-600">{{ $row->present }} / {{ $row->half_day }} / {{ $row->absent }}</td>
                            <td class="px-3 py-2.5 text-right text-slate-600">{{ $row->paid_leave }} / {{ $row->unpaid_leave }}</td>
                            <td class="px-3 py-2.5 text-right text-rose-600">{{ $money($row->advances) }}</td>
                            <td class="px-3 py-2.5 text-right">{{ $money($row->gross_salary) }}</td>
                            <td class="px-3 py-2.5 text-right font-semibold text-slate-900">{{ $money($row->net_salary) }}</td>
                            <td class="px-4 py-2.5 text-xs text-slate-600">{{ $row->payroll_status }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</x-app-layout>
