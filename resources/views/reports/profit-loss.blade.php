@php($money = fn ($v) => number_format((float) $v, 2))

<x-app-layout title="Profit & Loss Report">
    <x-slot name="header">Profit &amp; Loss Statement</x-slot>
    <x-slot name="subheader">Period: {{ $from }} to {{ $to }}</x-slot>

    <x-slot name="actions">
        <a href="{{ route('reports.index') }}" class="rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">Reports</a>
        <a href="{{ route('reports.profit-loss', ['from' => $from, 'to' => $to, 'export' => 'csv']) }}" class="rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">Export CSV</a>
        <button type="button" onclick="window.print()" class="rounded-lg bg-slate-900 px-3.5 py-2 text-sm font-medium text-white hover:bg-slate-800">Print</button>
    </x-slot>

    <form method="GET" action="{{ route('reports.profit-loss') }}" class="card mb-6 flex flex-wrap items-end gap-3 p-4 print:hidden">
        <div><label class="mb-1 block text-xs text-slate-500">From</label><input type="date" name="from" value="{{ $from }}" class="rounded-lg border-slate-300 text-sm"></div>
        <div><label class="mb-1 block text-xs text-slate-500">To</label><input type="date" name="to" value="{{ $to }}" class="rounded-lg border-slate-300 text-sm"></div>
        <button type="submit" class="rounded-lg bg-slate-900 px-4 py-2 text-sm font-medium text-white hover:bg-slate-800">Apply</button>
    </form>

    <div class="grid grid-cols-1 gap-4 sm:grid-cols-3 print:grid-cols-3">
        <x-stat-card label="Total Sales Revenue" :value="$money($salesTotal)" icon="cart" color="emerald" :hint="$salesCount.' invoice(s) · Collected: '.$money($salesPaid)" />
        <x-stat-card label="Total Expenses" :value="$money($totalExpenses)" icon="banknotes" color="rose" :hint="$expensesByCategory->count().' expense category(ies)'" />
        <x-stat-card label="Net Profit / Loss" :value="$money($netProfit)" icon="chart" :color="$netProfit >= 0 ? 'brand' : 'rose'" :hint="$netProfit >= 0 ? 'Profitable period' : 'Net loss period'" />
    </div>

    <div class="card mt-6 overflow-hidden">
        <div class="border-b border-slate-100 px-5 py-4"><h2 class="font-semibold text-slate-900">Expenses Breakdown by Category</h2></div>
        <table class="min-w-full divide-y divide-slate-200 text-sm">
            <thead class="bg-slate-50 text-left text-xs font-medium uppercase tracking-wider text-slate-500">
                <tr>
                    <th class="px-5 py-3">Category</th>
                    <th class="px-5 py-3 text-right">Entries</th>
                    <th class="px-5 py-3 text-right">Amount</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 bg-white">
                @forelse ($expensesByCategory as $cat)
                    <tr>
                        <td class="px-5 py-3 font-medium text-slate-900">{{ $cat->category_name }}</td>
                        <td class="px-5 py-3 text-right text-slate-600">{{ $cat->entries_count }}</td>
                        <td class="px-5 py-3 text-right font-semibold text-rose-600">{{ $money($cat->total_amount) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="3" class="px-5 py-8 text-center text-slate-400">No expenses recorded in this period.</td></tr>
                @endforelse
            </tbody>
            <tfoot class="border-t-2 border-slate-200 bg-slate-50 font-bold">
                <tr><td class="px-5 py-3" colspan="2">Total Sales Revenue</td><td class="px-5 py-3 text-right text-emerald-700">{{ $money($salesTotal) }}</td></tr>
                <tr><td class="px-5 py-3" colspan="2">Less: Total Expenses</td><td class="px-5 py-3 text-right text-rose-600">-{{ $money($totalExpenses) }}</td></tr>
                <tr class="text-base"><td class="px-5 py-3" colspan="2">Net Profit / Loss</td><td class="px-5 py-3 text-right {{ $netProfit >= 0 ? 'text-emerald-700' : 'text-rose-600' }}">{{ $money($netProfit) }}</td></tr>
            </tfoot>
        </table>
    </div>
</x-app-layout>
