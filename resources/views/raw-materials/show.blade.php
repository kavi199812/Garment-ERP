<x-app-layout :title="$rawMaterial->name.' — Stock Ledger'">
    <x-slot name="header">{{ $rawMaterial->name }}</x-slot>
    <x-slot name="subheader">SKU: {{ $rawMaterial->sku }} · Complete immutable stock movement history.</x-slot>

    <x-slot name="actions">
        <a href="{{ route('raw-materials.index') }}" class="inline-flex items-center gap-1.5 rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">
            <x-icon name="arrow-left" class="h-4 w-4" />
            Raw Materials
        </a>
        @can('raw_materials.manage')
            <a href="{{ route('raw-materials.edit', $rawMaterial) }}" class="inline-flex items-center gap-1.5 rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">
                <x-icon name="pencil" class="h-4 w-4" />
                Edit
            </a>
        @endcan
    </x-slot>

    <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
        <x-stat-card label="Current Stock" :value="number_format((float) $rawMaterial->current_stock, 2).' '.$rawMaterial->unit->value" icon="cube"
                     :color="$rawMaterial->isLowStock() ? 'rose' : 'emerald'"
                     :hint="$rawMaterial->isLowStock() ? 'Below or at reorder level' : 'Healthy stock level'" />
        <x-stat-card label="Reorder Level" :value="number_format((float) $rawMaterial->reorder_level, 2).' '.$rawMaterial->unit->value" icon="exclamation" color="amber" />
        <x-stat-card label="Weighted Avg. Cost" :value="number_format((float) $rawMaterial->average_cost, 2)" icon="banknotes" color="brand"
                     :hint="'Total value: '.number_format($rawMaterial->stockValue(), 2)" />
    </div>

    <div class="card mt-6 overflow-hidden">
        <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4">
            <h2 class="font-semibold text-slate-900">Stock Movements</h2>
            <span class="text-xs text-slate-500">{{ $movements->total() }} entries</span>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-left text-xs font-medium uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="px-5 py-3">Date</th>
                        <th class="px-5 py-3">Type</th>
                        <th class="px-5 py-3 text-right">Quantity</th>
                        <th class="px-5 py-3 text-right">Unit Cost</th>
                        <th class="px-5 py-3 text-right">Balance After</th>
                        <th class="px-5 py-3">Notes</th>
                        <th class="px-5 py-3">Recorded By</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 bg-white">
                    @forelse ($movements as $m)
                        @php($isIn = $m->direction === \App\Enums\StockDirection::In)
                        <tr class="hover:bg-slate-50">
                            <td class="px-5 py-3 text-slate-600">{{ $m->movement_date->format('d M Y') }}</td>
                            <td class="px-5 py-3">
                                <span @class([
                                    'inline-flex rounded-full px-2 py-0.5 text-xs font-medium',
                                    'bg-emerald-50 text-emerald-700' => $isIn,
                                    'bg-rose-50 text-rose-700' => ! $isIn,
                                ])>{{ $m->type->label() }}</span>
                            </td>
                            <td class="px-5 py-3 text-right font-semibold {{ $isIn ? 'text-emerald-700' : 'text-rose-600' }}">
                                {{ $isIn ? '+' : '-' }}{{ number_format((float) $m->quantity, 2) }}
                            </td>
                            <td class="px-5 py-3 text-right text-slate-600">{{ number_format((float) $m->unit_cost, 2) }}</td>
                            <td class="px-5 py-3 text-right font-medium text-slate-900">{{ number_format((float) $m->balance_after, 2) }}</td>
                            <td class="px-5 py-3 text-slate-600">{{ $m->notes ?: '—' }}</td>
                            <td class="px-5 py-3 text-slate-500">{{ $m->creator?->name ?? 'System' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-5 py-10 text-center text-slate-400">No stock movements recorded yet.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($movements->hasPages())
            <div class="border-t border-slate-200 px-5 py-3">{{ $movements->links() }}</div>
        @endif
    </div>
</x-app-layout>
