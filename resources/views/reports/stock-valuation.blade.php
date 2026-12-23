@php($money = fn ($v) => number_format((float) $v, 2))

<x-app-layout title="Stock Valuation Report">
    <x-slot name="header">Stock Valuation &amp; Current Stock</x-slot>
    <x-slot name="subheader">Live inventory levels and valuation across Raw Materials and Finished Goods.</x-slot>

    <x-slot name="actions">
        <a href="{{ route('reports.index') }}" class="rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">Reports</a>
        <a href="{{ route('reports.stock-valuation', ['export' => 'csv', 'type' => 'raw']) }}" class="rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">CSV (Raw)</a>
        <a href="{{ route('reports.stock-valuation', ['export' => 'csv', 'type' => 'finished']) }}" class="rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">CSV (Finished)</a>
        <button type="button" onclick="window.print()" class="rounded-lg bg-slate-900 px-3.5 py-2 text-sm font-medium text-white hover:bg-slate-800">Print</button>
    </x-slot>

    <div class="mb-6 grid grid-cols-1 gap-4 sm:grid-cols-3">
        <x-stat-card label="Raw Materials Value" :value="$money($rawTotalValue)" icon="cube" color="brand" :hint="$rawLowStockCount.' low stock item(s)'" />
        <x-stat-card label="Finished Goods (Retail Value)" :value="$money($finishedRetailValue)" icon="cart" color="emerald" :hint="$finishedLowStockCount.' low/out of stock'" />
        <x-stat-card label="Finished Goods (Est. Cost)" :value="$money($finishedCostValue)" icon="banknotes" color="sky" />
    </div>

    <div x-data="{ tab: 'raw' }">
        <div class="mb-4 flex gap-2 print:hidden">
            <button type="button" @click="tab = 'raw'" :class="tab === 'raw' ? 'bg-slate-900 text-white' : 'bg-white text-slate-700 border border-slate-300'" class="rounded-lg px-4 py-2 text-sm font-medium">Raw Materials ({{ $rawMaterials->count() }})</button>
            <button type="button" @click="tab = 'finished'" :class="tab === 'finished' ? 'bg-slate-900 text-white' : 'bg-white text-slate-700 border border-slate-300'" class="rounded-lg px-4 py-2 text-sm font-medium">Finished Goods ({{ $finishedProducts->count() }})</button>
        </div>

        {{-- Raw Materials --}}
        <div x-show="tab === 'raw'" class="card overflow-hidden print:!block">
            <div class="border-b border-slate-100 px-5 py-3.5"><h2 class="font-semibold text-slate-900">Raw Materials Stock</h2></div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50 text-left text-xs font-medium uppercase text-slate-500">
                        <tr>
                            <th class="px-5 py-2.5">Material</th>
                            <th class="px-5 py-2.5">SKU</th>
                            <th class="px-5 py-2.5 text-right">Stock</th>
                            <th class="px-5 py-2.5 text-right">Avg Cost</th>
                            <th class="px-5 py-2.5 text-right">Valuation</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 bg-white">
                        @foreach ($rawMaterials as $m)
                            <tr class="{{ $m->isLowStock() ? 'bg-rose-50/40' : '' }}">
                                <td class="px-5 py-2.5 font-medium text-slate-900">
                                    {{ $m->name }}
                                    @if ($m->isLowStock()) <span class="ml-1 rounded-full bg-rose-100 px-2 py-0.5 text-[11px] text-rose-700">Low</span> @endif
                                </td>
                                <td class="px-5 py-2.5 font-mono text-xs text-slate-600">{{ $m->sku }}</td>
                                <td class="px-5 py-2.5 text-right font-semibold">{{ number_format((float) $m->current_stock, 2) }} {{ $m->unit->value }}</td>
                                <td class="px-5 py-2.5 text-right text-slate-600">{{ $money($m->average_cost) }}</td>
                                <td class="px-5 py-2.5 text-right font-semibold text-slate-900">{{ $money($m->stockValue()) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Finished Goods --}}
        <div x-show="tab === 'finished'" x-cloak class="card mt-6 overflow-hidden print:!block">
            <div class="border-b border-slate-100 px-5 py-3.5"><h2 class="font-semibold text-slate-900">Finished Goods Stock</h2></div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50 text-left text-xs font-medium uppercase text-slate-500">
                        <tr>
                            <th class="px-5 py-2.5">Product</th>
                            <th class="px-5 py-2.5">Size / Color</th>
                            <th class="px-5 py-2.5 text-right">Stock</th>
                            <th class="px-5 py-2.5 text-right">Selling Price</th>
                            <th class="px-5 py-2.5 text-right">Retail Value</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 bg-white">
                        @foreach ($finishedProducts as $p)
                            <tr class="{{ $p->isLowStock() ? 'bg-amber-50/40' : '' }}">
                                <td class="px-5 py-2.5 font-medium text-slate-900">{{ $p->name }} <span class="font-mono text-xs text-slate-400">({{ $p->sku }})</span></td>
                                <td class="px-5 py-2.5 text-slate-600">{{ collect([$p->size, $p->color])->filter()->implode(' / ') ?: '—' }}</td>
                                <td class="px-5 py-2.5 text-right font-semibold">{{ number_format((float) $p->current_stock, 2) }} {{ $p->unit->value }}</td>
                                <td class="px-5 py-2.5 text-right text-slate-600">{{ $money($p->selling_price) }}</td>
                                <td class="px-5 py-2.5 text-right font-semibold text-slate-900">{{ $money((float) $p->current_stock * (float) $p->selling_price) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</x-app-layout>
