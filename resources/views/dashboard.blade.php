@php($money = fn ($v) => number_format((float) $v, 2))

<x-app-layout title="Dashboard">
    <x-slot name="header">Welcome back, {{ str(auth()->user()->name)->before(' ') }}</x-slot>
    <x-slot name="subheader">Real-time factory operations, sales, production, and financial overview.</x-slot>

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

    {{-- Top Live KPI Cards --}}
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-{{ $canViewFinancials ? '5' : '3' }}">
        <x-stat-card label="Sales Today" :value="$money($stats['salesToday'])" icon="cart" color="emerald"
                     :hint="'Month: '.$money($stats['salesMonth'])" />
        <x-stat-card label="Produced Today" :value="number_format($stats['producedToday'], 0).' pcs'" icon="cog" color="brand"
                     hint="Finished garments logged today" />
        <x-stat-card label="Attendance Today" :value="$stats['presentToday'].' / '.$stats['activeEmployees']" icon="users" color="sky"
                     :hint="'Absent: '.$stats['absentToday'].' · Leave: '.$stats['onLeaveToday']" />
        @if ($canViewFinancials)
            <x-stat-card label="Monthly Expenses" :value="$money($stats['expensesMonth'])" icon="banknotes" color="rose"
                         :hint="'Since '.now()->startOfMonth()->format('d M')" />
            <x-stat-card label="Est. Net Profit (Month)" :value="$money($stats['estNetProfit'])" icon="chart"
                         :color="$stats['estNetProfit'] >= 0 ? 'emerald' : 'rose'"
                         hint="Sales minus expenses" />
        @endif
    </div>

    {{-- Alerts Panel --}}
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

    {{-- Recent Activity: Latest Invoices + Latest Daily Production + Low Stock --}}
    <div class="mt-6 grid grid-cols-1 gap-6 xl:grid-cols-3">
        {{-- Latest Invoices --}}
        <div class="card xl:col-span-2">
            <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4">
                <h2 class="font-semibold text-slate-900">Latest Sales Invoices</h2>
                <a href="{{ route('sales.index') }}" class="text-sm font-medium text-brand-600 hover:text-brand-500">View all</a>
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
                            <tr><td colspan="5" class="px-5 py-10 text-center text-slate-400">No sales recorded yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Right column: Latest Production + Low Stock --}}
        <div class="space-y-6">
            <div class="card">
                <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4">
                    <h2 class="font-semibold text-slate-900">Latest Daily Production</h2>
                    <a href="{{ route('productions.index') }}" class="text-xs font-medium text-brand-600 hover:text-brand-500">View all</a>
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
                        <li class="px-5 py-8 text-center text-sm text-slate-400">No production logged yet.</li>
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
