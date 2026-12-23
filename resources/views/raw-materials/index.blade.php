<x-app-layout title="Raw Materials">
    <x-slot name="header">Raw Materials Inventory</x-slot>
    <x-slot name="subheader">Track fabric, trims, and accessories with real-time stock alerts and movement history.</x-slot>

    <x-slot name="actions">
        @can('purchases.create')
            <a href="{{ route('purchases.create') }}"
               class="inline-flex items-center gap-1.5 rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm font-medium text-slate-700 shadow-sm hover:bg-slate-50">
                <x-icon name="plus" class="h-4 w-4 text-slate-500" />
                New Purchase
            </a>
        @endcan
        @can('raw_materials.manage')
            <a href="{{ route('raw-materials.create') }}"
               class="inline-flex items-center gap-1.5 rounded-lg bg-brand-600 px-3.5 py-2 text-sm font-medium text-white shadow-sm hover:bg-brand-500">
                <x-icon name="plus" class="h-4 w-4" />
                Add Material
            </a>
        @endcan
    </x-slot>

    <div x-data="{
        modalOpen: false,
        loading: false,
        material: null,
        movements: [],
        historyUrl: '',
        async openHistory(url) {
            this.modalOpen = true;
            this.loading = true;
            this.historyUrl = url;
            this.material = null;
            this.movements = [];
            try {
                const res = await fetch(url, { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' } });
                const data = await res.json();
                this.material = data.material;
                this.movements = data.movements;
            } finally {
                this.loading = false;
            }
        }
    }" @keydown.escape.window="modalOpen = false">

        {{-- Filters --}}
        <form method="GET" action="{{ route('raw-materials.index') }}" class="card mb-6 p-4">
            <div class="flex flex-col gap-3 sm:flex-row sm:items-center">
                <div class="relative flex-1">
                    <x-icon name="search" class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" />
                    <input type="text" name="search" value="{{ $search }}" placeholder="Search by name, SKU, or category..."
                           class="w-full rounded-lg border-slate-300 pl-9 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">
                </div>
                <label class="inline-flex cursor-pointer items-center gap-2 rounded-lg border border-slate-200 px-3 py-2 text-sm text-slate-700">
                    <input type="checkbox" name="low_stock" value="1" @checked($lowStockOnly) onchange="this.form.submit()"
                           class="rounded border-slate-300 text-rose-600 focus:ring-rose-500">
                    <span>Low Stock Only</span>
                    @if ($lowStockCount > 0)
                        <span class="rounded-full bg-rose-100 px-2 py-0.5 text-xs font-semibold text-rose-700">{{ $lowStockCount }}</span>
                    @endif
                </label>
                <div class="flex items-center gap-2">
                    <button type="submit" class="rounded-lg bg-slate-900 px-4 py-2 text-sm font-medium text-white hover:bg-slate-800">Filter</button>
                    @if ($search !== '' || $lowStockOnly)
                        <a href="{{ route('raw-materials.index') }}" class="rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-600 hover:bg-slate-50">Reset</a>
                    @endif
                </div>
            </div>
        </form>

        {{-- Table --}}
        <div class="card overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50 text-left text-xs font-medium uppercase tracking-wider text-slate-500">
                        <tr>
                            <th class="px-5 py-3">Material</th>
                            <th class="px-5 py-3">SKU</th>
                            <th class="px-5 py-3">Unit</th>
                            <th class="px-5 py-3 text-right">Current Stock</th>
                            <th class="px-5 py-3 text-right">Reorder Level</th>
                            <th class="px-5 py-3 text-right">Avg. Cost</th>
                            <th class="px-5 py-3">Stock Status</th>
                            <th class="px-5 py-3 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 bg-white">
                        @forelse ($materials as $material)
                            @php($low = $material->isLowStock())
                            <tr class="{{ $low ? 'bg-rose-50/40 hover:bg-rose-50/70' : 'hover:bg-slate-50' }}">
                                <td class="px-5 py-3.5">
                                    <a href="{{ route('raw-materials.show', $material) }}" class="font-medium text-slate-900 hover:text-brand-600">
                                        {{ $material->name }}
                                    </a>
                                    @if ($material->category || $material->color)
                                        <p class="text-xs text-slate-500">{{ collect([$material->category, $material->color])->filter()->implode(' · ') }}</p>
                                    @endif
                                </td>
                                <td class="px-5 py-3.5 font-mono text-xs text-slate-600">{{ $material->sku }}</td>
                                <td class="px-5 py-3.5 text-slate-600">{{ $material->unit->label() }}</td>
                                <td class="px-5 py-3.5 text-right font-semibold {{ $low ? 'text-rose-600' : 'text-slate-900' }}">
                                    {{ number_format((float) $material->current_stock, 2) }}
                                </td>
                                <td class="px-5 py-3.5 text-right text-slate-600">{{ number_format((float) $material->reorder_level, 2) }}</td>
                                <td class="px-5 py-3.5 text-right text-slate-600">{{ number_format((float) $material->average_cost, 2) }}</td>
                                <td class="px-5 py-3.5">
                                    @if ($low)
                                        <span class="inline-flex items-center gap-1 rounded-full bg-rose-100 px-2.5 py-0.5 text-xs font-semibold text-rose-700">
                                            <x-icon name="exclamation" class="h-3.5 w-3.5" />
                                            Low Stock
                                        </span>
                                    @else
                                        <span class="inline-flex rounded-full bg-emerald-50 px-2.5 py-0.5 text-xs font-medium text-emerald-700">In Stock</span>
                                    @endif
                                </td>
                                <td class="px-5 py-3.5 text-right">
                                    <div class="inline-flex items-center justify-end gap-1.5">
                                        <button type="button" @click="openHistory('{{ route('raw-materials.show', $material) }}')"
                                                title="Stock Movement History"
                                                class="inline-flex items-center gap-1 rounded-md border border-slate-200 bg-white px-2 py-1 text-xs font-medium text-slate-700 hover:bg-slate-50 hover:text-brand-600">
                                            <x-icon name="arrows-up-down" class="h-3.5 w-3.5" />
                                            History
                                        </button>
                                        @can('raw_materials.manage')
                                            <a href="{{ route('raw-materials.edit', $material) }}" title="Edit"
                                               class="rounded-md p-1.5 text-slate-500 hover:bg-slate-100 hover:text-brand-600">
                                                <x-icon name="pencil" class="h-4 w-4" />
                                            </a>
                                            <form method="POST" action="{{ route('raw-materials.destroy', $material) }}"
                                                  onsubmit="return confirm('Delete raw material {{ addslashes($material->name) }}?')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" title="Delete" class="rounded-md p-1.5 text-slate-500 hover:bg-rose-50 hover:text-rose-600">
                                                    <x-icon name="trash" class="h-4 w-4" />
                                                </button>
                                            </form>
                                        @endcan
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="px-5 py-12 text-center text-slate-400">No raw materials found.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($materials->hasPages())
                <div class="border-t border-slate-200 px-5 py-3">{{ $materials->links() }}</div>
            @endif
        </div>

        {{-- Stock Movement History Modal --}}
        <div x-cloak x-show="modalOpen" class="fixed inset-0 z-50 flex items-center justify-center p-4" role="dialog" aria-modal="true">
            <div x-show="modalOpen" x-transition.opacity @click="modalOpen = false" class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm"></div>

            <div x-show="modalOpen" x-transition class="relative z-10 flex max-h-[85vh] w-full max-w-3xl flex-col overflow-hidden rounded-xl bg-white shadow-2xl">
                <div class="flex items-center justify-between border-b border-slate-200 px-6 py-4">
                    <div>
                        <h3 class="text-base font-semibold text-slate-900" x-text="material ? `${material.name} (${material.sku})` : 'Stock Movement History'"></h3>
                        <p class="mt-0.5 text-xs text-slate-500" x-show="material">
                            Current Balance: <span class="font-semibold text-slate-800" x-text="material ? `${material.current_stock} ${material.unit}` : ''"></span>
                            · Reorder Level: <span x-text="material ? material.reorder_level : ''"></span>
                        </p>
                    </div>
                    <button type="button" @click="modalOpen = false" class="rounded-md p-1.5 text-slate-400 hover:bg-slate-100 hover:text-slate-600">
                        <x-icon name="x" class="h-5 w-5" />
                    </button>
                </div>

                <div class="flex-1 overflow-y-auto p-6">
                    <div x-show="loading" class="py-12 text-center text-sm text-slate-400">Loading movements...</div>

                    <div x-show="!loading && movements.length === 0" class="py-12 text-center text-sm text-slate-400">
                        No stock movements recorded yet.
                    </div>

                    <div x-show="!loading && movements.length > 0" class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-slate-200 text-sm">
                            <thead class="bg-slate-50 text-left text-xs font-medium uppercase tracking-wider text-slate-500">
                                <tr>
                                    <th class="px-4 py-2.5">Date</th>
                                    <th class="px-4 py-2.5">Type</th>
                                    <th class="px-4 py-2.5 text-right">Qty</th>
                                    <th class="px-4 py-2.5 text-right">Balance After</th>
                                    <th class="px-4 py-2.5">Notes</th>
                                    <th class="px-4 py-2.5">By</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                <template x-for="m in movements" :key="m.id">
                                    <tr>
                                        <td class="whitespace-nowrap px-4 py-2.5 text-slate-600" x-text="m.date"></td>
                                        <td class="whitespace-nowrap px-4 py-2.5">
                                            <span class="inline-flex rounded-full px-2 py-0.5 text-xs font-medium"
                                                  :class="m.direction === 'in' ? 'bg-emerald-50 text-emerald-700' : 'bg-rose-50 text-rose-700'"
                                                  x-text="m.type"></span>
                                        </td>
                                        <td class="whitespace-nowrap px-4 py-2.5 text-right font-semibold"
                                            :class="m.direction === 'in' ? 'text-emerald-700' : 'text-rose-600'"
                                            x-text="(m.direction === 'in' ? '+' : '-') + m.quantity"></td>
                                        <td class="whitespace-nowrap px-4 py-2.5 text-right font-medium text-slate-900" x-text="m.balance_after"></td>
                                        <td class="px-4 py-2.5 text-slate-600" x-text="m.notes || '—'"></td>
                                        <td class="whitespace-nowrap px-4 py-2.5 text-xs text-slate-500" x-text="m.by"></td>
                                    </tr>
                                </template>
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="flex items-center justify-between border-t border-slate-200 bg-slate-50 px-6 py-3">
                    <a :href="historyUrl" class="text-xs font-medium text-brand-600 hover:text-brand-500">Open full movement ledger &rarr;</a>
                    <button type="button" @click="modalOpen = false" class="rounded-lg border border-slate-300 bg-white px-3.5 py-1.5 text-sm font-medium text-slate-700 hover:bg-slate-50">Close</button>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
