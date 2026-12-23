@php($money = fn ($v) => number_format((float) $v, 2))

<x-app-layout title="Sales Invoices">
    <x-slot name="header">Sales Invoices</x-slot>
    <x-slot name="subheader">Track POS invoices, credit collections, and printable receipts.</x-slot>

    <x-slot name="actions">
        @can('pos.access')
            <a href="{{ route('pos.create') }}" class="inline-flex items-center gap-1.5 rounded-lg bg-brand-600 px-3.5 py-2 text-sm font-medium text-white shadow-sm hover:bg-brand-500">
                <x-icon name="cart" class="h-4 w-4" /> New Sale (POS)
            </a>
        @endcan
    </x-slot>

    <div class="mb-6 grid grid-cols-1 gap-4 sm:grid-cols-3">
        <x-stat-card label="Filtered Sales" :value="$money($summary['total'])" icon="cart" color="brand" />
        <x-stat-card label="Collected" :value="$money($summary['paid'])" icon="banknotes" color="emerald" />
        <x-stat-card label="Customer Dues" :value="$money($summary['due'])" icon="exclamation" :color="$summary['due'] > 0 ? 'rose' : 'sky'" />
    </div>

    <form method="GET" action="{{ route('sales.index') }}" class="card mb-6 p-4">
        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-6">
            <div class="lg:col-span-2">
                <input type="text" name="search" value="{{ $filters['search'] ?? '' }}" placeholder="Search invoice number..."
                       class="w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">
            </div>
            <div>
                <select name="customer_id" class="w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">
                    <option value="">All Customers</option>
                    @foreach ($customers as $c)
                        <option value="{{ $c->id }}" @selected(($filters['customer_id'] ?? '') == $c->id)>{{ $c->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <select name="payment_status" class="w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">
                    <option value="">All Statuses</option>
                    @foreach ($statuses as $val => $label)
                        <option value="{{ $val }}" @selected(($filters['payment_status'] ?? '') === $val)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <input type="date" name="from" value="{{ $filters['from'] ?? '' }}" class="w-full rounded-lg border-slate-300 text-sm shadow-sm">
            </div>
            <div class="flex items-center gap-2">
                <input type="date" name="to" value="{{ $filters['to'] ?? '' }}" class="w-full rounded-lg border-slate-300 text-sm shadow-sm">
                <button type="submit" class="shrink-0 rounded-lg bg-slate-900 px-3.5 py-2 text-sm font-medium text-white hover:bg-slate-800">Go</button>
            </div>
        </div>
    </form>

    <div class="card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-left text-xs font-medium uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="px-5 py-3">Invoice</th>
                        <th class="px-5 py-3">Customer</th>
                        <th class="px-5 py-3">Date</th>
                        <th class="px-5 py-3 text-right">Total</th>
                        <th class="px-5 py-3 text-right">Paid</th>
                        <th class="px-5 py-3 text-right">Due</th>
                        <th class="px-5 py-3">Status</th>
                        <th class="px-5 py-3 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 bg-white">
                    @forelse ($sales as $sale)
                        <tr class="hover:bg-slate-50">
                            <td class="px-5 py-3.5 font-semibold text-brand-600">
                                <a href="{{ route('sales.show', $sale) }}" class="hover:underline">{{ $sale->invoice_no }}</a>
                                <p class="text-xs font-normal text-slate-400">{{ $sale->items_count }} item(s) · {{ $sale->payment_method->label() }}</p>
                            </td>
                            <td class="px-5 py-3.5 text-slate-800">{{ $sale->customer->name }}</td>
                            <td class="px-5 py-3.5 text-slate-600">{{ $sale->sale_date->format('d M Y') }}</td>
                            <td class="px-5 py-3.5 text-right font-medium text-slate-900">{{ $money($sale->total_amount) }}</td>
                            <td class="px-5 py-3.5 text-right text-emerald-700">{{ $money($sale->paid_amount) }}</td>
                            <td class="px-5 py-3.5 text-right font-semibold {{ $sale->due_amount > 0 ? 'text-rose-600' : 'text-slate-500' }}">{{ $money($sale->due_amount) }}</td>
                            <td class="px-5 py-3.5">
                                <span @class([
                                    'inline-flex rounded-full px-2.5 py-0.5 text-xs font-medium',
                                    'bg-emerald-50 text-emerald-700' => $sale->payment_status === \App\Enums\PaymentStatus::Paid,
                                    'bg-amber-50 text-amber-700' => $sale->payment_status === \App\Enums\PaymentStatus::Partial,
                                    'bg-rose-50 text-rose-700' => $sale->payment_status === \App\Enums\PaymentStatus::Unpaid,
                                ])>{{ $sale->payment_status->label() }}</span>
                            </td>
                            <td class="px-5 py-3.5 text-right">
                                <div class="inline-flex items-center justify-end gap-1.5">
                                    <a href="{{ route('sales.show', $sale) }}" title="View / Collect" class="rounded-md p-1.5 text-slate-500 hover:bg-slate-100 hover:text-brand-600">
                                        <x-icon name="eye" class="h-4 w-4" />
                                    </a>
                                    <a href="{{ route('sales.print', [$sale, 'format' => 'a4']) }}" target="_blank" title="Print Invoice" class="rounded-md p-1.5 text-slate-500 hover:bg-slate-100 hover:text-brand-600">
                                        <x-icon name="printer" class="h-4 w-4" />
                                    </a>
                                    @can('sales.delete')
                                        <form method="POST" action="{{ route('sales.destroy', $sale) }}" onsubmit="return confirm('Delete invoice {{ $sale->invoice_no }} and restore finished goods stock?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" title="Delete Invoice" class="rounded-md p-1.5 text-slate-500 hover:bg-rose-50 hover:text-rose-600">
                                                <x-icon name="trash" class="h-4 w-4" />
                                            </button>
                                        </form>
                                    @endcan
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="px-5 py-12 text-center text-slate-400">No sales invoices found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($sales->hasPages())
            <div class="border-t border-slate-200 px-5 py-3">{{ $sales->links() }}</div>
        @endif
    </div>
</x-app-layout>
