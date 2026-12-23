@php($money = fn ($v) => number_format((float) $v, 2))

<x-app-layout title="Sales & Customer Dues Report">
    <x-slot name="header">Sales &amp; Customer Due Report</x-slot>
    <x-slot name="subheader">Period: {{ $from }} to {{ $to }}</x-slot>

    <x-slot name="actions">
        <a href="{{ route('reports.index') }}" class="rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">Reports</a>
        <a href="{{ route('reports.sales-dues', ['from' => $from, 'to' => $to, 'customer_id' => $customerId, 'export' => 'csv']) }}" class="rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">Export CSV</a>
        <button type="button" onclick="window.print()" class="rounded-lg bg-slate-900 px-3.5 py-2 text-sm font-medium text-white hover:bg-slate-800">Print</button>
    </x-slot>

    <form method="GET" action="{{ route('reports.sales-dues') }}" class="card mb-6 flex flex-wrap items-end gap-3 p-4 print:hidden">
        <div>
            <label class="mb-1 block text-xs text-slate-500">Customer</label>
            <select name="customer_id" class="rounded-lg border-slate-300 text-sm">
                <option value="">All Customers</option>
                @foreach ($customers as $c)
                    <option value="{{ $c->id }}" @selected($customerId == $c->id)>{{ $c->name }}</option>
                @endforeach
            </select>
        </div>
        <div><label class="mb-1 block text-xs text-slate-500">From</label><input type="date" name="from" value="{{ $from }}" class="rounded-lg border-slate-300 text-sm"></div>
        <div><label class="mb-1 block text-xs text-slate-500">To</label><input type="date" name="to" value="{{ $to }}" class="rounded-lg border-slate-300 text-sm"></div>
        <button type="submit" class="rounded-lg bg-slate-900 px-4 py-2 text-sm font-medium text-white hover:bg-slate-800">Apply</button>
    </form>

    <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
        <x-stat-card label="Total Sales" :value="$money($summary['totalSales'])" icon="cart" color="brand" :hint="$summary['invoiceCount'].' invoice(s)'" />
        <x-stat-card label="Total Collected" :value="$money($summary['totalPaid'])" icon="banknotes" color="emerald" />
        <x-stat-card label="Outstanding Dues" :value="$money($summary['totalDue'])" icon="exclamation" color="rose" />
    </div>

    @if ($customerDues->isNotEmpty())
        <div class="card mt-6 overflow-hidden">
            <div class="border-b border-slate-100 px-5 py-3.5"><h2 class="font-semibold text-slate-900">Outstanding Customer Balances</h2></div>
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-left text-xs font-medium uppercase text-slate-500">
                    <tr>
                        <th class="px-5 py-2.5">Customer</th>
                        <th class="px-5 py-2.5 text-right">Unpaid Invoices</th>
                        <th class="px-5 py-2.5 text-right">Billed</th>
                        <th class="px-5 py-2.5 text-right">Paid</th>
                        <th class="px-5 py-2.5 text-right">Due</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 bg-white">
                    @foreach ($customerDues as $row)
                        <tr>
                            <td class="px-5 py-2.5 font-medium text-slate-900">{{ $row->customer_name }} <span class="text-xs text-slate-400">{{ $row->phone }}</span></td>
                            <td class="px-5 py-2.5 text-right text-slate-600">{{ $row->unpaid_invoices }}</td>
                            <td class="px-5 py-2.5 text-right">{{ $money($row->total_billed) }}</td>
                            <td class="px-5 py-2.5 text-right text-emerald-700">{{ $money($row->total_paid) }}</td>
                            <td class="px-5 py-2.5 text-right font-bold text-rose-600">{{ $money($row->total_due) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</x-app-layout>
