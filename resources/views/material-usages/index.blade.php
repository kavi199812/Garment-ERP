<x-app-layout title="Manual Material Usage">
    <x-slot name="header">Manual Material Usage History</x-slot>
    <x-slot name="subheader">Track daily raw materials issued to the factory floor (stock-out from Raw Materials).</x-slot>

    <x-slot name="actions">
        <a href="{{ route('productions.summary') }}"
           class="inline-flex items-center gap-1.5 rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm font-medium text-slate-700 shadow-sm hover:bg-slate-50">
            <x-icon name="printer" class="h-4 w-4 text-slate-500" />
            Daily Summary
        </a>
        @can('material_usage.create')
            <a href="{{ route('material-usages.create') }}"
               class="inline-flex items-center gap-1.5 rounded-lg bg-brand-600 px-3.5 py-2 text-sm font-medium text-white shadow-sm hover:bg-brand-500">
                <x-icon name="plus" class="h-4 w-4" />
                Record Material Usage
            </a>
        @endcan
    </x-slot>

    {{-- Summary KPIs --}}
    <div class="mb-6 grid grid-cols-1 gap-4 sm:grid-cols-3">
        <x-stat-card label="Issues Logged Today" :value="$summary['todayEntries']" icon="clock" color="sky" />
        <x-stat-card label="Filtered Entries" :value="$summary['entriesCount']" icon="cube" color="brand" />
        <x-stat-card label="Est. Material Cost" :value="number_format($summary['filteredCost'], 2)" icon="banknotes" color="amber" hint="Based on weighted average cost" />
    </div>

    {{-- Filters --}}
    <form method="GET" action="{{ route('material-usages.index') }}" class="card mb-6 p-4">
        <div class="grid grid-cols-1 gap-3 sm:grid-cols-4">
            <div>
                <label class="mb-1 block text-xs font-medium text-slate-500">Raw Material</label>
                <select name="raw_material_id" class="w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">
                    <option value="">All Raw Materials</option>
                    @foreach ($rawMaterials as $rm)
                        <option value="{{ $rm->id }}" @selected(($filters['raw_material_id'] ?? '') == $rm->id)>
                            {{ $rm->name }} ({{ $rm->sku }})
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
                    <a href="{{ route('material-usages.index') }}" class="rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-600 hover:bg-slate-50">Reset</a>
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
                        <th class="px-5 py-3">Date</th>
                        <th class="px-5 py-3">Raw Material</th>
                        <th class="px-5 py-3 text-right">Qty Used</th>
                        <th class="px-5 py-3 text-right">Est. Cost</th>
                        <th class="px-5 py-3">Purpose / Issued To</th>
                        <th class="px-5 py-3">Recorded By</th>
                        @can('material_usage.delete')
                            <th class="px-5 py-3 text-right">Action</th>
                        @endcan
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 bg-white">
                    @forelse ($usages as $usage)
                        <tr class="hover:bg-slate-50">
                            <td class="px-5 py-3.5 text-slate-700">{{ $usage->usage_date->format('d M Y') }}</td>
                            <td class="px-5 py-3.5">
                                <a href="{{ route('raw-materials.show', $usage->rawMaterial) }}" class="font-medium text-slate-900 hover:text-brand-600">
                                    {{ $usage->rawMaterial->name }}
                                </a>
                                <p class="font-mono text-xs text-slate-400">{{ $usage->rawMaterial->sku }}</p>
                            </td>
                            <td class="px-5 py-3.5 text-right font-semibold text-rose-600">
                                -{{ number_format((float) $usage->quantity, 2) }}
                                <span class="text-xs font-normal text-slate-400">{{ $usage->rawMaterial->unit->value }}</span>
                            </td>
                            <td class="px-5 py-3.5 text-right text-slate-700">{{ number_format((float) $usage->total_cost, 2) }}</td>
                            <td class="px-5 py-3.5 text-slate-600">
                                {{ $usage->purpose ?: '—' }}
                                @if ($usage->issuedTo)
                                    <p class="text-xs text-slate-400">Issued to: {{ $usage->issuedTo->name }}</p>
                                @endif
                            </td>
                            <td class="px-5 py-3.5 text-xs text-slate-500">{{ $usage->creator?->name ?? 'System' }}</td>
                            @can('material_usage.delete')
                                <td class="px-5 py-3.5 text-right">
                                    <form method="POST" action="{{ route('material-usages.destroy', $usage) }}"
                                          onsubmit="return confirm('Delete this usage entry and restore {{ (float) $usage->quantity }} {{ $usage->rawMaterial->unit->value }} back to raw material stock?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" title="Delete & Restore Stock" class="rounded-md p-1.5 text-slate-500 hover:bg-rose-50 hover:text-rose-600">
                                            <x-icon name="trash" class="h-4 w-4" />
                                        </button>
                                    </form>
                                </td>
                            @endcan
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-5 py-12 text-center text-slate-400">No material usage records found.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($usages->hasPages())
            <div class="border-t border-slate-200 px-5 py-3">{{ $usages->links() }}</div>
        @endif
    </div>
</x-app-layout>
