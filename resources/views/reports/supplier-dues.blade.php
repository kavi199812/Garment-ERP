@php($money = fn ($v) => number_format((float) $v, 2))

<x-app-layout title="Supplier Due Report">
    <x-slot name="header">Supplier Due Report</x-slot>
    <x-slot name="subheader">Outstanding payables across all unpaid and partially paid purchase invoices.</x-slot>

    <x-slot name="actions">
        <a href="{{ route('purchases.index') }}" class="inline-flex items-center gap-1.5 rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">
            <x-icon name="arrow-left" class="h-4 w-4" />
            Purchases
        </a>
        <button type="button" onclick="window.print()"
                class="inline-flex items-center gap-1.5 rounded-lg bg-slate-900 px-3.5 py-2 text-sm font-medium text-white shadow-sm hover:bg-slate-800">
            <x-icon name="printer" class="h-4 w-4" />
            Print Report
        </button>
    </x-slot>

    {{-- Print-only header --}}
    <div class="hidden border-b-2 border-slate-900 pb-4 print:mb-6 print:block">
        <div class="flex items-baseline justify-between">
            <div>
                <h1 class="text-xl font-bold text-slate-900">{{ config('app.name') }} — Supplier Due Report</h1>
                <p class="text-xs text-slate-500">
                    Generated on {{ now()->format('d M Y, H:i') }}
                    @if (! empty($filters['from']) || ! empty($filters['to']))
                        · Period: {{ $filters['from'] ?: 'Start' }} to {{ $filters['to'] ?: 'Today' }}
                    @endif
                </p>
            </div>
            <div class="text-right text-sm font-bold text-slate-900">
                Total Payable: {{ $money($summary['totalPayable']) }}
            </div>
        </div>
    </div>

    {{-- KPI Cards --}}
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-3 print:grid-cols-3">
        <x-stat-card label="Total Payable" :value="$money($summary['totalPayable'])" icon="banknotes" color="rose"
                     :hint="'Across '.$summary['suppliersWithDues'].' supplier(s)'" />
        <x-stat-card label="Total Unpaid Invoices" :value="$summary['totalUnpaidInvoices']" icon="cube" color="amber"
                     hint="Unpaid & partially paid GRNs" />
        <x-stat-card label="Overdue / Oldest Due"
                     :value="$summary['overdueCount'] > 0 ? $summary['overdueCount'].' Overdue' : ($summary['oldestDueDate'] ? $summary['oldestDueDate']->format('d M Y') : 'None')"
                     icon="clock" color="brand"
                     :hint="$summary['oldestDueDate'] ? 'Oldest unpaid invoice: '.$summary['oldestDueDate']->format('d M Y') : 'All invoices settled'" />
    </div>

    {{-- Filters (hidden on print) --}}
    <form method="GET" action="{{ route('reports.supplier-dues') }}" class="card mt-6 p-4 print:hidden">
        <div class="grid grid-cols-1 gap-3 sm:grid-cols-4">
            <div>
                <label class="mb-1 block text-xs font-medium text-slate-500">Supplier</label>
                <select name="supplier_id" class="w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">
                    <option value="">All Suppliers</option>
                    @foreach ($suppliers as $supplier)
                        <option value="{{ $supplier->id }}" @selected(($filters['supplier_id'] ?? '') == $supplier->id)>{{ $supplier->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="mb-1 block text-xs font-medium text-slate-500">From Date</label>
                <input type="date" name="from" value="{{ $filters['from'] ?? '' }}"
                       class="w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">
            </div>
            <div>
                <label class="mb-1 block text-xs font-medium text-slate-500">To Date</label>
                <input type="date" name="to" value="{{ $filters['to'] ?? '' }}"
                       class="w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">
            </div>
            <div class="flex items-end gap-2">
                <button type="submit" class="rounded-lg bg-slate-900 px-4 py-2 text-sm font-medium text-white hover:bg-slate-800">Apply</button>
                @if (collect($filters)->filter()->isNotEmpty())
                    <a href="{{ route('reports.supplier-dues') }}" class="rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-600 hover:bg-slate-50">Reset</a>
                @endif
            </div>
        </div>
    </form>

    {{-- Grouped Supplier Due Table --}}
    <div class="mt-6 space-y-4">
        @forelse ($supplierGroups as $group)
            <div class="card overflow-hidden break-inside-avoid print:border-slate-300 print:shadow-none">
                <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-200 bg-slate-50 px-5 py-3.5">
                    <div>
                        <a href="{{ route('suppliers.show', $group->supplier) }}" class="text-base font-semibold text-slate-900 hover:text-brand-600">
                            {{ $group->supplier->name }}
                        </a>
                        <p class="text-xs text-slate-500">
                            {{ collect([$group->supplier->company_name, $group->supplier->phone])->filter()->implode(' · ') }}
                            · {{ $group->invoice_count }} unpaid invoice(s)
                            @if ($group->overdue_count > 0)
                                · <span class="font-semibold text-rose-600">{{ $group->overdue_count }} overdue</span>
                            @endif
                        </p>
                    </div>
                    <div class="text-right">
                        <p class="text-xs uppercase tracking-wider text-slate-400">Supplier Due</p>
                        <p class="text-lg font-bold text-rose-600">{{ $money($group->due_amount) }}</p>
                    </div>
                </div>

                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-100 text-sm">
                        <thead class="bg-white text-left text-xs font-medium uppercase tracking-wider text-slate-400">
                            <tr>
                                <th class="px-5 py-2.5">GRN Ref</th>
                                <th class="px-5 py-2.5">Supplier Inv #</th>
                                <th class="px-5 py-2.5">Purchase Date</th>
                                <th class="px-5 py-2.5">Due Date</th>
                                <th class="px-5 py-2.5 text-right">Total</th>
                                <th class="px-5 py-2.5 text-right">Paid</th>
                                <th class="px-5 py-2.5 text-right">Due</th>
                                <th class="px-5 py-2.5 text-right print:hidden">Action</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 bg-white">
                            @foreach ($group->invoices as $inv)
                                <tr class="hover:bg-slate-50">
                                    <td class="px-5 py-2.5 font-medium text-brand-600">
                                        <a href="{{ route('purchases.show', $inv) }}" class="hover:underline">{{ $inv->reference_no }}</a>
                                    </td>
                                    <td class="px-5 py-2.5 text-slate-600">{{ $inv->supplier_invoice_no ?: '—' }}</td>
                                    <td class="px-5 py-2.5 text-slate-600">{{ $inv->purchase_date->format('d M Y') }}</td>
                                    <td class="px-5 py-2.5">
                                        @if ($inv->due_date)
                                            <span class="{{ $inv->due_date->isPast() ? 'font-semibold text-rose-600' : 'text-slate-600' }}">
                                                {{ $inv->due_date->format('d M Y') }}
                                            </span>
                                        @else
                                            <span class="text-slate-400">—</span>
                                        @endif
                                    </td>
                                    <td class="px-5 py-2.5 text-right text-slate-700">{{ $money($inv->total_amount) }}</td>
                                    <td class="px-5 py-2.5 text-right text-emerald-700">{{ $money($inv->paid_amount) }}</td>
                                    <td class="px-5 py-2.5 text-right font-semibold text-rose-600">{{ $money($inv->due_amount) }}</td>
                                    <td class="px-5 py-2.5 text-right print:hidden">
                                        <a href="{{ route('purchases.show', $inv) }}" class="text-xs font-medium text-brand-600 hover:text-brand-500">Settle &rarr;</a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @empty
            <div class="card px-6 py-16 text-center">
                <p class="text-base font-medium text-slate-700">No unpaid supplier dues found.</p>
                <p class="mt-1 text-sm text-slate-400">All matching purchase invoices have been settled.</p>
            </div>
        @endforelse
    </div>
</x-app-layout>
