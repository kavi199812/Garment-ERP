<x-app-layout title="Finished Products">
    <x-slot name="header">Finished Products Catalog</x-slot>
    <x-slot name="subheader">Garment SKUs, sizes, colors, selling prices, and live finished goods stock.</x-slot>

    <x-slot name="actions">
        @can('finished_products.manage')
            <a href="{{ route('productions.create') }}"
               class="inline-flex items-center gap-1.5 rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm font-medium text-slate-700 shadow-sm hover:bg-slate-50">
                <x-icon name="plus" class="h-4 w-4 text-slate-500" />
                Log Production
            </a>
            <a href="{{ route('finished-products.create') }}"
               class="inline-flex items-center gap-1.5 rounded-lg bg-brand-600 px-3.5 py-2 text-sm font-medium text-white shadow-sm hover:bg-brand-500">
                <x-icon name="plus" class="h-4 w-4" />
                Add Product
            </a>
        @endcan
    </x-slot>

    {{-- Summary strip --}}
    <div class="mb-6 grid grid-cols-1 gap-4 sm:grid-cols-3">
        <x-stat-card label="Active Products" :value="$summary['total']" icon="cube" color="brand" />
        <x-stat-card label="Low Stock" :value="$summary['lowStock']" icon="exclamation" color="amber" hint="At or below reorder level" />
        <x-stat-card label="Out of Stock" :value="$summary['outOfStock']" icon="exclamation" color="rose" hint="Zero units available" />
    </div>

    <div x-data="{
        modalOpen: false,
        loading: false,
        product: null,
        movements: [],
        historyUrl: '',
        async openHistory(url) {
            this.modalOpen = true;
            this.loading = true;
            this.historyUrl = url;
            this.product = null;
            this.movements = [];
            try {
                const res = await fetch(url, { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' } });
                const data = await res.json();
                this.product = data.product;
                this.movements = data.movements;
            } finally {
                this.loading = false;
            }
        }
    }" @keydown.escape.window="modalOpen = false">

        {{-- Filters --}}
        <form method="GET" action="{{ route('finished-products.index') }}" class="card mb-6 p-4">
            <div class="flex flex-col gap-3 sm:flex-row sm:items-center">
                <div class="relative flex-1">
                    <x-icon name="search" class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" />
                    <input type="text" name="search" value="{{ $search }}" placeholder="Search by name, SKU, size, color, or category..."
                           class="w-full rounded-lg border-slate-300 pl-9 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">
                </div>
                <select name="stock" onchange="this.form.submit()"
                        class="rounded-lg border-slate-300 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">
                    <option value="">All Stock Levels</option>
                    <option value="low" @selected($stockFilter === 'low')>Low Stock</option>
                    <option value="out" @selected($stockFilter === 'out')>Out of Stock</option>
                </select>
                <div class="flex items-center gap-2">
                    <button type="submit" class="rounded-lg bg-slate-900 px-4 py-2 text-sm font-medium text-white hover:bg-slate-800">Filter</button>
                    @if ($search !== '' || $stockFilter !== '')
                        <a href="{{ route('finished-products.index') }}" class="rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-600 hover:bg-slate-50">Reset</a>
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
                            <th class="px-5 py-3">Product</th>
                            <th class="px-5 py-3">SKU</th>
                            <th class="px-5 py-3">Size / Color</th>
                            <th class="px-5 py-3 text-right">Selling Price</th>
                            <th class="px-5 py-3 text-right">Current Stock</th>
                            <th class="px-5 py-3">Stock Status</th>
                            <th class="px-5 py-3 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 bg-white">
                        @forelse ($products as $product)
                            @php
                                $qty = (float) $product->current_stock;
                                $isOut = $qty <= 0;
                                $isLow = ! $isOut && $product->isLowStock();
                            @endphp
                            <tr class="hover:bg-slate-50">
                                <td class="px-5 py-3.5">
                                    <a href="{{ route('finished-products.show', $product) }}" class="font-medium text-slate-900 hover:text-brand-600">
                                        {{ $product->name }}
                                    </a>
                                    @if ($product->category)
                                        <p class="text-xs text-slate-400">{{ $product->category }}</p>
                                    @endif
                                </td>
                                <td class="px-5 py-3.5 font-mono text-xs text-slate-600">{{ $product->sku }}</td>
                                <td class="px-5 py-3.5 text-slate-600">
                                    {{ collect([$product->size, $product->color])->filter()->implode(' / ') ?: '—' }}
                                </td>
                                <td class="px-5 py-3.5 text-right font-medium text-slate-900">{{ number_format((float) $product->selling_price, 2) }}</td>
                                <td class="px-5 py-3.5 text-right font-semibold {{ $isOut ? 'text-rose-600' : ($isLow ? 'text-amber-600' : 'text-slate-900') }}">
                                    {{ number_format($qty, 2) }} <span class="text-xs font-normal text-slate-400">{{ $product->unit->value }}</span>
                                </td>
                                <td class="px-5 py-3.5">
                                    @if ($isOut)
                                        <span class="inline-flex rounded-full bg-rose-100 px-2.5 py-0.5 text-xs font-semibold text-rose-700">Out of Stock</span>
                                    @elseif ($isLow)
                                        <span class="inline-flex rounded-full bg-amber-100 px-2.5 py-0.5 text-xs font-semibold text-amber-800">Low Stock</span>
                                    @else
                                        <span class="inline-flex rounded-full bg-emerald-50 px-2.5 py-0.5 text-xs font-medium text-emerald-700">In Stock</span>
                                    @endif
                                </td>
                                <td class="px-5 py-3.5 text-right">
                                    <div class="inline-flex items-center justify-end gap-1.5">
                                        <button type="button" @click="openHistory('{{ route('finished-products.show', $product) }}')"
                                                class="inline-flex items-center gap-1 rounded-md border border-slate-200 bg-white px-2 py-1 text-xs font-medium text-slate-700 hover:bg-slate-50 hover:text-brand-600">
                                            <x-icon name="arrows-up-down" class="h-3.5 w-3.5" />
                                            History
                                        </button>
                                        @can('finished_products.manage')
                                            <a href="{{ route('finished-products.edit', $product) }}" title="Edit"
                                               class="rounded-md p-1.5 text-slate-500 hover:bg-slate-100 hover:text-brand-600">
                                                <x-icon name="pencil" class="h-4 w-4" />
                                            </a>
                                            <form method="POST" action="{{ route('finished-products.destroy', $product) }}"
                                                  onsubmit="return confirm('Delete product {{ addslashes($product->name) }}?')">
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
                                <td colspan="7" class="px-5 py-12 text-center text-slate-400">No finished products found.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($products->hasPages())
                <div class="border-t border-slate-200 px-5 py-3">{{ $products->links() }}</div>
            @endif
        </div>

        {{-- Stock Movement History Modal --}}
        <div x-cloak x-show="modalOpen" class="fixed inset-0 z-50 flex items-center justify-center p-4" role="dialog" aria-modal="true">
            <div x-show="modalOpen" x-transition.opacity @click="modalOpen = false" class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm"></div>

            <div x-show="modalOpen" x-transition class="relative z-10 flex max-h-[85vh] w-full max-w-3xl flex-col overflow-hidden rounded-xl bg-white shadow-2xl">
                <div class="flex items-center justify-between border-b border-slate-200 px-6 py-4">
                    <div>
                        <h3 class="text-base font-semibold text-slate-900" x-text="product ? `${product.name} (${product.sku})` : 'Stock Movement History'"></h3>
                        <p class="mt-0.5 text-xs text-slate-500" x-show="product">
                            Current Stock: <span class="font-semibold text-slate-800" x-text="product ? `${product.current_stock} ${product.unit}` : ''"></span>
                        </p>
                    </div>
                    <button type="button" @click="modalOpen = false" class="rounded-md p-1.5 text-slate-400 hover:bg-slate-100 hover:text-slate-600">
                        <x-icon name="x" class="h-5 w-5" />
                    </button>
                </div>

                <div class="flex-1 overflow-y-auto p-6">
                    <div x-show="loading" class="py-12 text-center text-sm text-slate-400">Loading movements...</div>
                    <div x-show="!loading && movements.length === 0" class="py-12 text-center text-sm text-slate-400">No stock movements recorded yet.</div>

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
