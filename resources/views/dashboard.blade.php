@php
    $money = fn ($v) => number_format((float) $v, 2);
    $presets = [
        'today' => 'Today',
        'yesterday' => 'Yesterday',
        'this_week' => 'This Week',
        'this_month' => 'This Month',
        'last_month' => 'Last Month',
        'custom' => 'Custom Range',
    ];
@endphp

<x-app-layout title="Dashboard">
    <x-slot name="header">Welcome back, {{ str(auth()->user()->name)->before(' ') }}</x-slot>
    <x-slot name="subheader">Showing factory overview for <strong>{{ $period['label'] }}</strong> ({{ $period['dateRangeText'] }}).</x-slot>

    <x-slot name="actions">
        @can('pos.access')
            <a href="{{ route('pos.create') }}" class="inline-flex items-center gap-1.5 rounded-lg bg-brand-600 px-3.5 py-2 text-sm font-medium text-white shadow-sm hover:bg-brand-500">
                <x-icon name="cart" class="h-4 w-4" /> New POS Sale
            </a>
        @endcan
        @can('production.create')
            <a href="{{ route('productions.create') }}" class="inline-flex items-center gap-1.5 rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">
                <x-icon name="cog" class="h-4 w-4 text-slate-500" /> Log Production
            </a>
        @endcan
    </x-slot>

    {{-- Period Filter Bar --}}
    <div x-data="{ showCustom: {{ $period['range'] === 'custom' ? 'true' : 'false' }} }" class="card mb-6 p-3.5">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div class="flex flex-wrap items-center gap-1.5">
                @foreach ($presets as $key => $label)
                    @if ($key === 'custom')
                        <button type="button" @click="showCustom = !showCustom"
                                @class([
                                    'rounded-lg px-3 py-1.5 text-xs font-medium transition',
                                    'bg-brand-600 text-white shadow-sm' => $period['range'] === 'custom',
                                    'bg-slate-100 text-slate-700 hover:bg-slate-200' => $period['range'] !== 'custom',
                                ])>
                            {{ $label }}
                        </button>
                    @else
                        <a href="{{ route('dashboard', ['range' => $key]) }}"
                           @class([
                               'rounded-lg px-3 py-1.5 text-xs font-medium transition',
                               'bg-brand-600 text-white shadow-sm' => $period['range'] === $key,
                               'bg-slate-100 text-slate-700 hover:bg-slate-200' => $period['range'] !== $key,
                           ])>
                            {{ $label }}
                        </a>
                    @endif
                @endforeach
            </div>

            <span class="text-xs font-medium text-slate-400">{{ $period['dateRangeText'] }}</span>
        </div>

        {{-- Custom Date Range Form --}}
        <form x-show="showCustom" x-collapse x-cloak method="GET" action="{{ route('dashboard') }}"
              class="mt-3 flex flex-wrap items-end gap-3 border-t border-slate-100 pt-3">
            <input type="hidden" name="range" value="custom">
            <div>
                <label for="dash_from" class="mb-1 block text-xs font-medium text-slate-500">From Date</label>
                <input id="dash_from" type="date" name="from" value="{{ $period['from'] }}" required
                       class="rounded-lg border-slate-300 text-xs shadow-sm focus:border-brand-500 focus:ring-brand-500">
            </div>
            <div>
                <label for="dash_to" class="mb-1 block text-xs font-medium text-slate-500">To Date</label>
                <input id="dash_to" type="date" name="to" value="{{ $period['to'] }}" required
                       class="rounded-lg border-slate-300 text-xs shadow-sm focus:border-brand-500 focus:ring-brand-500">
            </div>
            <button type="submit" class="rounded-lg bg-slate-900 px-4 py-2 text-xs font-semibold text-white hover:bg-slate-800">
                Apply Range
            </button>
        </form>
    </div>

    {{-- Top Live KPI Cards --}}
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3 {{ $canViewFinancials ? 'xl:grid-cols-5' : 'xl:grid-cols-3' }}">
        <x-stat-card label="Sales Revenue" :value="$money($stats['salesPeriod'])" icon="cart" color="emerald"
                     :hint="$stats['salesCount'].' invoice(s) · Paid: '.$money($stats['salesCollected'])" />
        <x-stat-card label="Produced" :value="number_format($stats['producedPeriod'], 0).' pcs'" icon="cog" color="brand"
                     hint="Finished garments logged" />
        <x-stat-card label="Attendance"
                     :value="$period['isSingleDay'] ? $stats['presentCount'].' / '.$stats['activeEmployees'] : $stats['presentCount'].' days'"
                     icon="users" color="sky"
                     :hint="'Absent: '.$stats['absentCount'].' · Leave: '.$stats['onLeaveCount']" />
        @if ($canViewFinancials)
            <x-stat-card label="Total Expenses" :value="$money($stats['expensesPeriod'])" icon="banknotes" color="rose"
                         :hint="$period['dateRangeText']" />
            <x-stat-card label="Est. Net Profit" :value="$money($stats['estNetProfit'])" icon="chart"
                         :color="$stats['estNetProfit'] >= 0 ? 'emerald' : 'rose'"
                         hint="Sales minus expenses" />
        @endif
    </div>

    {{-- Live Alerts Panel --}}
    <div class="mt-6 grid grid-cols-1 gap-4 sm:grid-cols-3">
        <a href="{{ route('raw-materials.index', ['low_stock' => 1]) }}" class="card flex items-center justify-between p-4 transition hover:border-rose-300">
            <div>
                <p class="text-xs font-medium uppercase tracking-wider text-slate-400">Low Stock Raw Materials</p>
                <p class="mt-1 text-xl font-bold {{ $stats['lowStockCount'] > 0 ? 'text-rose-600' : 'text-emerald-700' }}">{{ $stats['lowStockCount'] }} item(s)</p>
            </div>
            <span class="rounded-full bg-rose-50 p-2.5 text-rose-600"><x-icon name="exclamation" /></span>
        </a>

        <a href="{{ route('reports.supplier-dues') }}" class="card flex items-center justify-between p-4 transition hover:border-amber-300">
            <div>
                <p class="text-xs font-medium uppercase tracking-wider text-slate-400">Pending Supplier Dues</p>
                <p class="mt-1 text-xl font-bold {{ $stats['supplierDues'] > 0 ? 'text-amber-700' : 'text-slate-700' }}">{{ $money($stats['supplierDues']) }}</p>
            </div>
            <span class="rounded-full bg-amber-50 p-2.5 text-amber-600"><x-icon name="banknotes" /></span>
        </a>

        <a href="{{ route('reports.sales-dues') }}" class="card flex items-center justify-between p-4 transition hover:border-brand-300">
            <div>
                <p class="text-xs font-medium uppercase tracking-wider text-slate-400">Pending Customer Dues</p>
                <p class="mt-1 text-xl font-bold {{ $stats['customerDues'] > 0 ? 'text-brand-600' : 'text-slate-700' }}">{{ $money($stats['customerDues']) }}</p>
            </div>
            <span class="rounded-full bg-brand-50 p-2.5 text-brand-600"><x-icon name="cart" /></span>
        </a>
    </div>

    {{-- Recent Activity --}}
    <div class="mt-6 grid grid-cols-1 gap-6 xl:grid-cols-3">
        {{-- Invoices in Period --}}
        <div class="card xl:col-span-2">
            <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4">
                <h2 class="font-semibold text-slate-900">Sales Invoices ({{ $period['label'] }})</h2>
                <a href="{{ route('sales.index', ['from' => $period['from'], 'to' => $period['to']]) }}" class="text-sm font-medium text-brand-600 hover:text-brand-500">View all</a>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-100 text-sm">
                    <thead class="bg-slate-50 text-left text-xs font-medium uppercase tracking-wider text-slate-500">
                        <tr>
                            <th class="px-5 py-3">Invoice</th>
                            <th class="px-5 py-3">Customer</th>
                            <th class="px-5 py-3">Date</th>
                            <th class="px-5 py-3 text-right">Amount</th>
                            <th class="px-5 py-3">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($recentSales as $sale)
                            <tr class="hover:bg-slate-50">
                                <td class="px-5 py-3 font-medium text-brand-600">
                                    <a href="{{ route('sales.show', $sale) }}" class="hover:underline">{{ $sale->invoice_no }}</a>
                                </td>
                                <td class="px-5 py-3 text-slate-600">{{ $sale->customer->name }}</td>
                                <td class="px-5 py-3 text-slate-600">{{ $sale->sale_date->format('d M Y') }}</td>
                                <td class="px-5 py-3 text-right font-medium">{{ $money($sale->total_amount) }}</td>
                                <td class="px-5 py-3">
                                    <span @class([
                                        'inline-flex rounded-full px-2 py-0.5 text-xs font-medium',
                                        'bg-emerald-50 text-emerald-700' => $sale->payment_status === \App\Enums\PaymentStatus::Paid,
                                        'bg-amber-50 text-amber-700' => $sale->payment_status === \App\Enums\PaymentStatus::Partial,
                                        'bg-rose-50 text-rose-700' => $sale->payment_status === \App\Enums\PaymentStatus::Unpaid,
                                    ])>{{ $sale->payment_status->label() }}</span>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="px-5 py-10 text-center text-slate-400">No sales recorded in this period.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Right column: Production in Period + Low Stock --}}
        <div class="space-y-6">
            <div class="card">
                <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4">
                    <h2 class="font-semibold text-slate-900">Production ({{ $period['label'] }})</h2>
                    <a href="{{ route('productions.index', ['from' => $period['from'], 'to' => $period['to']]) }}" class="text-xs font-medium text-brand-600 hover:text-brand-500">View all</a>
                </div>
                <ul class="divide-y divide-slate-100">
                    @forelse ($recentProductions as $prod)
                        <li class="flex items-center justify-between gap-3 px-5 py-3">
                            <div class="min-w-0">
                                <p class="truncate text-sm font-medium text-slate-900">{{ $prod->finishedProduct->name }}</p>
                                <p class="text-xs text-slate-400">{{ $prod->production_date->format('d M Y') }} · {{ $prod->batch_no }}</p>
                            </div>
                            <span class="shrink-0 text-sm font-semibold text-emerald-700">+{{ (float) $prod->quantity }} {{ $prod->finishedProduct->unit->value }}</span>
                        </li>
                    @empty
                        <li class="px-5 py-8 text-center text-sm text-slate-400">No production logged in this period.</li>
                    @endforelse
                </ul>
            </div>

            <div class="card">
                <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4">
                    <h2 class="font-semibold text-slate-900">Low Stock Materials</h2>
                    <a href="{{ route('raw-materials.index', ['low_stock' => 1]) }}" class="text-xs font-medium text-brand-600 hover:text-brand-500">Inventory</a>
                </div>
                <ul class="divide-y divide-slate-100">
                    @forelse ($lowStock as $material)
                        <li class="flex items-center justify-between gap-3 px-5 py-3">
                            <div class="min-w-0">
                                <p class="truncate text-sm font-medium text-slate-900">{{ $material->name }}</p>
                                <p class="text-xs text-slate-400">{{ $material->sku }} · Reorder at {{ (float) $material->reorder_level }}</p>
                            </div>
                            <span class="shrink-0 text-sm font-semibold text-rose-600">{{ (float) $material->current_stock }} {{ $material->unit->value }}</span>
                        </li>
                    @empty
                        <li class="px-5 py-8 text-center text-sm text-slate-400">All raw materials are above reorder level.</li>
                    @endforelse
                </ul>
            </div>
        </div>
    </div>
</x-app-layout>
