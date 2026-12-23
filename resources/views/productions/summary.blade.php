<x-app-layout title="Daily Production Summary">
    <x-slot name="header">Daily Production Summary</x-slot>
    <x-slot name="subheader">
        Side-by-side summary of Finished Garments Produced vs. Raw Materials Consumed
        ({{ \Carbon\Carbon::parse($from)->format('d M Y') }}@if($from !== $to) – {{ \Carbon\Carbon::parse($to)->format('d M Y') }}@endif).
    </x-slot>

    <x-slot name="actions">
        <a href="{{ route('productions.index') }}" class="inline-flex items-center gap-1.5 rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">
            <x-icon name="arrow-left" class="h-4 w-4" />
            Production
        </a>
        <button type="button" onclick="window.print()"
                class="inline-flex items-center gap-1.5 rounded-lg bg-slate-900 px-3.5 py-2 text-sm font-medium text-white shadow-sm hover:bg-slate-800">
            <x-icon name="printer" class="h-4 w-4" />
            Print Summary
        </button>
    </x-slot>

    {{-- Print-only header --}}
    <div class="hidden border-b-2 border-slate-900 pb-4 print:mb-6 print:block">
        <div class="flex items-baseline justify-between">
            <div>
                <h1 class="text-xl font-bold text-slate-900">{{ config('app.name') }} — Daily Production Summary</h1>
                <p class="text-xs text-slate-500">
                    Period: {{ \Carbon\Carbon::parse($from)->format('d M Y') }}
                    @if ($from !== $to)
                        to {{ \Carbon\Carbon::parse($to)->format('d M Y') }}
                    @endif
                    · Printed {{ now()->format('d M Y, H:i') }}
                </p>
            </div>
            <div class="text-right text-sm font-bold text-slate-900">
                Total Output: {{ number_format($summary['totalProduced'], 2) }} pcs
            </div>
        </div>
    </div>

    {{-- Filter bar (hidden on print) --}}
    <form method="GET" action="{{ route('productions.summary') }}" class="card mb-6 p-4 print:hidden">
        <div class="flex flex-wrap items-end gap-3">
            <div>
                <label class="mb-1 block text-xs font-medium text-slate-500">From Date</label>
                <input type="date" name="from" value="{{ $from }}"
                       class="rounded-lg border-slate-300 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">
            </div>
            <div>
                <label class="mb-1 block text-xs font-medium text-slate-500">To Date</label>
                <input type="date" name="to" value="{{ $to }}"
                       class="rounded-lg border-slate-300 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">
            </div>
            <button type="submit" class="rounded-lg bg-slate-900 px-4 py-2 text-sm font-medium text-white hover:bg-slate-800">Apply</button>
            <a href="{{ route('productions.summary') }}" class="rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-600 hover:bg-slate-50">Today</a>
        </div>
    </form>

    {{-- KPI Cards --}}
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4 print:grid-cols-4">
        <x-stat-card label="Finished Garments Produced" :value="number_format($summary['totalProduced'], 2)" icon="cog" color="emerald"
                     :hint="$summary['productTypes'].' distinct SKU(s)'" />
        <x-stat-card label="Rejected / Damaged" :value="number_format($summary['totalRejected'], 2)" icon="exclamation" color="amber" />
        <x-stat-card label="Raw Materials Consumed" :value="$summary['materialTypes'].' item(s)'" icon="cube" color="brand"
                     :hint="$usages->count().' usage entry/entries'" />
        <x-stat-card label="Est. Material Cost" :value="number_format($summary['totalMaterialCost'], 2)" icon="banknotes" color="rose" />
    </div>

    {{-- Side-by-side comparison --}}
    <div class="mt-6 grid grid-cols-1 gap-6 lg:grid-cols-2 print:grid-cols-2">
        {{-- Finished Garments Produced --}}
        <div class="card overflow-hidden print:border-slate-300 print:shadow-none">
            <div class="border-b border-slate-100 bg-emerald-50/60 px-5 py-3.5">
                <h2 class="font-semibold text-slate-900">Finished Garments Produced (Stock In)</h2>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50 text-left text-xs font-medium uppercase tracking-wider text-slate-500">
                        <tr>
                            <th class="px-4 py-2.5">Product</th>
                            <th class="px-4 py-2.5 text-right">Produced</th>
                            <th class="px-4 py-2.5 text-right">Rejected</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 bg-white">
                        @forelse ($producedByProduct as $row)
                            <tr>
                                <td class="px-4 py-2.5">
                                    <p class="font-medium text-slate-900">{{ $row->product->name }}</p>
                                    <p class="text-xs text-slate-400">
                                        {{ $row->product->sku }}
                                        {{ collect([$row->product->size, $row->product->color])->filter()->implode(' / ') ? ' · '.collect([$row->product->size, $row->product->color])->filter()->implode(' / ') : '' }}
                                    </p>
                                </td>
                                <td class="px-4 py-2.5 text-right font-semibold text-emerald-700">
                                    {{ number_format($row->quantity, 2) }} {{ $row->product->unit->value }}
                                </td>
                                <td class="px-4 py-2.5 text-right text-slate-600">
                                    {{ $row->rejected > 0 ? number_format($row->rejected, 2) : '—' }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="3" class="px-4 py-8 text-center text-slate-400">No finished garments logged in this period.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Raw Materials Consumed --}}
        <div class="card overflow-hidden print:border-slate-300 print:shadow-none">
            <div class="border-b border-slate-100 bg-rose-50/60 px-5 py-3.5">
                <h2 class="font-semibold text-slate-900">Raw Materials Consumed (Stock Out)</h2>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50 text-left text-xs font-medium uppercase tracking-wider text-slate-500">
                        <tr>
                            <th class="px-4 py-2.5">Raw Material</th>
                            <th class="px-4 py-2.5 text-right">Qty Consumed</th>
                            <th class="px-4 py-2.5 text-right">Est. Cost</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 bg-white">
                        @forelse ($consumedByMaterial as $row)
                            <tr>
                                <td class="px-4 py-2.5">
                                    <p class="font-medium text-slate-900">{{ $row->material->name }}</p>
                                    <p class="font-mono text-xs text-slate-400">{{ $row->material->sku }}</p>
                                </td>
                                <td class="px-4 py-2.5 text-right font-semibold text-rose-600">
                                    {{ number_format($row->quantity, 2) }} {{ $row->material->unit->value }}
                                </td>
                                <td class="px-4 py-2.5 text-right text-slate-700">{{ number_format($row->total_cost, 2) }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="3" class="px-4 py-8 text-center text-slate-400">No raw materials consumed in this period.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    {{-- Print-only signature row --}}
    <div class="mt-14 hidden grid-cols-3 gap-8 pt-6 text-center text-xs text-slate-500 print:grid">
        <div><div class="border-t border-slate-400 pt-2">Production Supervisor</div></div>
        <div><div class="border-t border-slate-400 pt-2">Store Keeper</div></div>
        <div><div class="border-t border-slate-400 pt-2">Factory Manager</div></div>
    </div>
</x-app-layout>
