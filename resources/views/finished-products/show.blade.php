<x-app-layout :title="$finishedProduct->name.' — Stock Ledger'">
    <x-slot name="header">{{ $finishedProduct->name }}</x-slot>
    <x-slot name="subheader">
        SKU: {{ $finishedProduct->sku }}
        {{ collect([$finishedProduct->size, $finishedProduct->color])->filter()->implode(' / ') ? ' · '.collect([$finishedProduct->size, $finishedProduct->color])->filter()->implode(' / ') : '' }}
    </x-slot>

    <x-slot name="actions">
        <a href="{{ route('finished-products.index') }}" class="inline-flex items-center gap-1.5 rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">
            <x-icon name="arrow-left" class="h-4 w-4" />
            Finished Products
        </a>
        @can('finished_products.manage')
            <a href="{{ route('finished-products.edit', $finishedProduct) }}" class="inline-flex items-center gap-1.5 rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">
                <x-icon name="pencil" class="h-4 w-4" />
                Edit
            </a>
        @endcan
    </x-slot>

    <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
        <x-stat-card label="Current Stock" :value="number_format((float) $finishedProduct->current_stock, 2).' '.$finishedProduct->unit->value" icon="cube"
                     :color="(float) $finishedProduct->current_stock <= 0 ? 'rose' : ($finishedProduct->isLowStock() ? 'amber' : 'emerald')" />
        <x-stat-card label="Selling Price" :value="number_format((float) $finishedProduct->selling_price, 2)" icon="banknotes" color="brand" />
        <x-stat-card label="Reorder Level" :value="number_format((float) $finishedProduct->reorder_level, 2).' '.$finishedProduct->unit->value" icon="exclamation" color="sky" />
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
                            <td class="px-5 py-3 text-right font-medium text-slate-900">{{ number_format((float) $m->balance_after, 2) }}</td>
                            <td class="px-5 py-3 text-slate-600">{{ $m->notes ?: '—' }}</td>
                            <td class="px-5 py-3 text-slate-500">{{ $m->creator?->name ?? 'System' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-5 py-10 text-center text-slate-400">No stock movements recorded yet.</td>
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
