@php($money = fn ($v) => number_format((float) $v, 2))

<x-app-layout title="Purchases & Dues">
    <x-slot name="header">Purchases &amp; Supplier Dues</x-slot>
    <x-slot name="subheader">Goods received notes (GRN), supplier invoices, and payment settlements.</x-slot>

    <x-slot name="actions">
        <a href="{{ route('reports.supplier-dues') }}"
           class="inline-flex items-center gap-1.5 rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm font-medium text-slate-700 shadow-sm hover:bg-slate-50">
            <x-icon name="banknotes" class="h-4 w-4 text-slate-500" />
            Supplier Due Report
        </a>
        @can('purchases.create')
            <a href="{{ route('purchases.create') }}"
               class="inline-flex items-center gap-1.5 rounded-lg bg-brand-600 px-3.5 py-2 text-sm font-medium text-white shadow-sm hover:bg-brand-500">
                <x-icon name="plus" class="h-4 w-4" />
                New Purchase Invoice
            </a>
        @endcan
    </x-slot>

    {{-- Summary strip --}}
    <div class="mb-6 grid grid-cols-1 gap-4 sm:grid-cols-3">
        <x-stat-card label="Filtered Purchases" :value="$money($summary['total'])" icon="cube" color="brand" />
        <x-stat-card label="Total Paid" :value="$money($summary['paid'])" icon="banknotes" color="emerald" />
        <x-stat-card label="Outstanding Due" :value="$money($summary['due'])" icon="exclamation" :color="$summary['due'] > 0 ? 'rose' : 'sky'" />
    </div>

    {{-- Filters --}}
    <form method="GET" action="{{ route('purchases.index') }}" class="card mb-6 p-4">
        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-6">
            <div class="lg:col-span-2">
                <input type="text" name="search" value="{{ $filters['search'] ?? '' }}" placeholder="Search GRN ref or supplier inv #..."
                       class="w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">
            </div>
            <div>
                <select name="supplier_id" class="w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">
                    <option value="">All Suppliers</option>
                    @foreach ($suppliers as $supplier)
                        <option value="{{ $supplier->id }}" @selected(($filters['supplier_id'] ?? '') == $supplier->id)>{{ $supplier->name }}</option>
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
                <input type="date" name="from" value="{{ $filters['from'] ?? '' }}" title="From date"
                       class="w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">
            </div>
            <div class="flex items-center gap-2">
                <input type="date" name="to" value="{{ $filters['to'] ?? '' }}" title="To date"
                       class="w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">
                <button type="submit" class="shrink-0 rounded-lg bg-slate-900 px-3.5 py-2 text-sm font-medium text-white hover:bg-slate-800">Go</button>
            </div>
        </div>
        @if (collect($filters)->filter()->isNotEmpty())
            <div class="mt-3 text-right">
                <a href="{{ route('purchases.index') }}" class="text-xs font-medium text-slate-500 hover:text-slate-700">Clear filters</a>
            </div>
        @endif
    </form>

    {{-- Table --}}
    <div class="card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-left text-xs font-medium uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="px-5 py-3">GRN Ref</th>
                        <th class="px-5 py-3">Supplier</th>
                        <th class="px-5 py-3">Date</th>
                        <th class="px-5 py-3 text-right">Grand Total</th>
                        <th class="px-5 py-3 text-right">Paid</th>
                        <th class="px-5 py-3 text-right">Due</th>
                        <th class="px-5 py-3">Status</th>
                        <th class="px-5 py-3 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 bg-white">
                    @forelse ($purchases as $purchase)
                        <tr class="hover:bg-slate-50">
                            <td class="px-5 py-3.5">
                                <a href="{{ route('purchases.show', $purchase) }}" class="font-semibold text-brand-600 hover:underline">
                                    {{ $purchase->reference_no }}
                                </a>
                                @if ($purchase->supplier_invoice_no)
                                    <p class="text-xs text-slate-400">Inv: {{ $purchase->supplier_invoice_no }}</p>
                                @endif
                            </td>
                            <td class="px-5 py-3.5">
                                <a href="{{ route('suppliers.show', $purchase->supplier) }}" class="font-medium text-slate-800 hover:text-brand-600">
                                    {{ $purchase->supplier->name }}
                                </a>
                                <p class="text-xs text-slate-400">{{ $purchase->items_count }} item(s)</p>
                            </td>
                            <td class="px-5 py-3.5 text-slate-600">
                                {{ $purchase->purchase_date->format('d M Y') }}
                                @if ($purchase->due_date && $purchase->due_amount > 0)
                                    <p class="text-xs {{ $purchase->due_date->isPast() ? 'font-medium text-rose-600' : 'text-slate-400' }}">
                                        Due {{ $purchase->due_date->format('d M Y') }}
                                    </p>
                                @endif
                            </td>
                            <td class="px-5 py-3.5 text-right font-medium text-slate-900">{{ $money($purchase->total_amount) }}</td>
                            <td class="px-5 py-3.5 text-right text-emerald-700">{{ $money($purchase->paid_amount) }}</td>
                            <td class="px-5 py-3.5 text-right font-semibold {{ $purchase->due_amount > 0 ? 'text-rose-600' : 'text-slate-500' }}">
                                {{ $money($purchase->due_amount) }}
                            </td>
                            <td class="px-5 py-3.5">
                                <span @class([
                                    'inline-flex rounded-full px-2.5 py-0.5 text-xs font-medium',
                                    'bg-emerald-50 text-emerald-700' => $purchase->payment_status === \App\Enums\PaymentStatus::Paid,
                                    'bg-amber-50 text-amber-700' => $purchase->payment_status === \App\Enums\PaymentStatus::Partial,
                                    'bg-rose-50 text-rose-700' => $purchase->payment_status === \App\Enums\PaymentStatus::Unpaid,
                                ])>{{ $purchase->payment_status->label() }}</span>
                            </td>
                            <td class="px-5 py-3.5 text-right">
                                <div class="inline-flex items-center justify-end gap-1.5">
                                    <a href="{{ route('purchases.show', $purchase) }}" title="View / Pay"
                                       class="rounded-md p-1.5 text-slate-500 hover:bg-slate-100 hover:text-brand-600">
                                        <x-icon name="eye" class="h-4 w-4" />
                                    </a>
                                    <a href="{{ route('purchases.print', $purchase) }}" target="_blank" title="Print GRN"
                                       class="rounded-md p-1.5 text-slate-500 hover:bg-slate-100 hover:text-brand-600">
                                        <x-icon name="printer" class="h-4 w-4" />
                                    </a>
                                    @can('purchases.delete')
                                        <form method="POST" action="{{ route('purchases.destroy', $purchase) }}"
                                              onsubmit="return confirm('Delete purchase {{ $purchase->reference_no }}? This will reverse stock and linked payments/expenses.')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" title="Delete Purchase" class="rounded-md p-1.5 text-slate-500 hover:bg-rose-50 hover:text-rose-600">
                                                <x-icon name="trash" class="h-4 w-4" />
                                            </button>
                                        </form>
                                    @endcan
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="px-5 py-12 text-center text-slate-400">No purchase invoices found.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($purchases->hasPages())
            <div class="border-t border-slate-200 px-5 py-3">{{ $purchases->links() }}</div>
        @endif
    </div>
</x-app-layout>
