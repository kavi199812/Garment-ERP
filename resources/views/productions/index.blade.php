<x-app-layout title="Daily Finished Goods">
    <x-slot name="header">Daily Production History</x-slot>
    <x-slot name="subheader">Log finished garments produced each day (stock-in to Finished Goods).</x-slot>

    <x-slot name="actions">
        <a href="{{ route('productions.summary') }}"
           class="inline-flex items-center gap-1.5 rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm font-medium text-slate-700 shadow-sm hover:bg-slate-50">
            <x-icon name="printer" class="h-4 w-4 text-slate-500" />
            Daily Summary
        </a>
        @can('production.create')
            <a href="{{ route('productions.create') }}"
               class="inline-flex items-center gap-1.5 rounded-lg bg-brand-600 px-3.5 py-2 text-sm font-medium text-white shadow-sm hover:bg-brand-500">
                <x-icon name="plus" class="h-4 w-4" />
                Log Daily Production
            </a>
        @endcan
    </x-slot>

    {{-- Summary KPIs --}}
    <div class="mb-6 grid grid-cols-1 gap-4 sm:grid-cols-3">
        <x-stat-card label="Produced Today" :value="number_format($summary['todayProduced'], 2)" icon="cog" color="emerald" hint="Good units logged today" />
        <x-stat-card label="Filtered Output" :value="number_format($summary['filteredProduced'], 2)" icon="cube" color="brand" :hint="$summary['entriesCount'].' batch entry/entries'" />
        <x-stat-card label="Filtered Rejects" :value="number_format($summary['filteredRejected'], 2)" icon="exclamation" color="amber" hint="Damaged / rejected pieces" />
    </div>

    {{-- Filters --}}
    <form method="GET" action="{{ route('productions.index') }}" class="card mb-6 p-4">
        <div class="grid grid-cols-1 gap-3 sm:grid-cols-4">
            <div>
                <label class="mb-1 block text-xs font-medium text-slate-500">Finished Product</label>
                <select name="finished_product_id" class="w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">
                    <option value="">All Products</option>
                    @foreach ($products as $p)
                        <option value="{{ $p->id }}" @selected(($filters['finished_product_id'] ?? '') == $p->id)>
                            {{ $p->name }}{{ $p->size ? " ({$p->size})" : '' }} — {{ $p->sku }}
                        </option>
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
                <button type="submit" class="rounded-lg bg-slate-900 px-4 py-2 text-sm font-medium text-white hover:bg-slate-800">Filter</button>
                @if (collect($filters)->filter()->isNotEmpty())
                    <a href="{{ route('productions.index') }}" class="rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-600 hover:bg-slate-50">Reset</a>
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
                        <th class="px-5 py-3">Date / Batch</th>
                        <th class="px-5 py-3">Finished Product</th>
                        <th class="px-5 py-3 text-right">Produced</th>
                        <th class="px-5 py-3 text-right">Rejected</th>
                        <th class="px-5 py-3">Notes</th>
                        <th class="px-5 py-3">Logged By</th>
                        <th class="px-5 py-3 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 bg-white">
                    @forelse ($productions as $prod)
                        <tr class="hover:bg-slate-50">
                            <td class="px-5 py-3.5">
                                <p class="font-medium text-slate-900">{{ $prod->production_date->format('d M Y') }}</p>
                                <p class="font-mono text-xs text-slate-400">{{ $prod->batch_no }}</p>
                            </td>
                            <td class="px-5 py-3.5">
                                <a href="{{ route('finished-products.show', $prod->finishedProduct) }}" class="font-medium text-slate-900 hover:text-brand-600">
                                    {{ $prod->finishedProduct->name }}
                                </a>
                                <p class="text-xs text-slate-400">
                                    {{ $prod->finishedProduct->sku }}
                                    {{ collect([$prod->finishedProduct->size, $prod->finishedProduct->color])->filter()->implode(' / ') ? ' · '.collect([$prod->finishedProduct->size, $prod->finishedProduct->color])->filter()->implode(' / ') : '' }}
                                </p>
                            </td>
                            <td class="px-5 py-3.5 text-right font-semibold text-emerald-700">
                                +{{ number_format((float) $prod->quantity, 2) }} <span class="text-xs font-normal text-slate-400">{{ $prod->finishedProduct->unit->value }}</span>
                            </td>
                            <td class="px-5 py-3.5 text-right text-slate-600">
                                {{ (float) $prod->rejected_quantity > 0 ? number_format((float) $prod->rejected_quantity, 2) : '—' }}
                            </td>
                            <td class="px-5 py-3.5 text-slate-600">{{ $prod->notes ?: '—' }}</td>
                            <td class="px-5 py-3.5 text-xs text-slate-500">{{ $prod->creator?->name ?? 'System' }}</td>
                            <td class="px-5 py-3.5 text-right">
                                <div class="inline-flex items-center justify-end gap-1.5">
                                    @can('production.create')
                                        <a href="{{ route('productions.edit', $prod) }}" title="Edit"
                                           class="rounded-md p-1.5 text-slate-500 hover:bg-slate-100 hover:text-brand-600">
                                            <x-icon name="pencil" class="h-4 w-4" />
                                        </a>
                                    @endcan
                                    @can('production.delete')
                                        <form method="POST" action="{{ route('productions.destroy', $prod) }}"
                                              onsubmit="return confirm('Delete batch {{ $prod->batch_no }} and reverse {{ (float) $prod->quantity }} units from finished stock?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" title="Delete & Reverse Stock" class="rounded-md p-1.5 text-slate-500 hover:bg-rose-50 hover:text-rose-600">
                                                <x-icon name="trash" class="h-4 w-4" />
                                            </button>
                                        </form>
                                    @endcan
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-5 py-12 text-center text-slate-400">No daily production entries found.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($productions->hasPages())
            <div class="border-t border-slate-200 px-5 py-3">{{ $productions->links() }}</div>
        @endif
    </div>
</x-app-layout>
