<x-app-layout title="Suppliers">
    <x-slot name="header">Suppliers</x-slot>
    <x-slot name="subheader">Manage raw material suppliers, purchase history, and payable balances.</x-slot>

    <x-slot name="actions">
        <a href="{{ route('reports.supplier-dues') }}"
           class="inline-flex items-center gap-1.5 rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm font-medium text-slate-700 shadow-sm hover:bg-slate-50">
            <x-icon name="banknotes" class="h-4 w-4 text-slate-500" />
            Due Report
        </a>
        @can('suppliers.create')
            <a href="{{ route('suppliers.create') }}"
               class="inline-flex items-center gap-1.5 rounded-lg bg-brand-600 px-3.5 py-2 text-sm font-medium text-white shadow-sm hover:bg-brand-500">
                <x-icon name="plus" class="h-4 w-4" />
                Add Supplier
            </a>
        @endcan
    </x-slot>

    {{-- Search --}}
    <form method="GET" action="{{ route('suppliers.index') }}" class="card mb-6 p-4">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center">
            <div class="relative flex-1">
                <x-icon name="search" class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" />
                <input type="text" name="search" value="{{ $search }}" placeholder="Search by supplier name, company, or phone..."
                       class="w-full rounded-lg border-slate-300 pl-9 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">
            </div>
            <div class="flex items-center gap-2">
                <button type="submit" class="rounded-lg bg-slate-900 px-4 py-2 text-sm font-medium text-white hover:bg-slate-800">Search</button>
                @if ($search !== '')
                    <a href="{{ route('suppliers.index') }}" class="rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-600 hover:bg-slate-50">Reset</a>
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
                        <th class="px-5 py-3">Supplier</th>
                        <th class="px-5 py-3">Phone</th>
                        <th class="px-5 py-3 text-right">Total Purchased</th>
                        <th class="px-5 py-3 text-right">Total Paid</th>
                        <th class="px-5 py-3 text-right">Current Due</th>
                        <th class="px-5 py-3">Status</th>
                        <th class="px-5 py-3 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 bg-white">
                    @forelse ($suppliers as $supplier)
                        @php
                            $purchased = (float) ($supplier->purchases_sum_total_amount ?? 0);
                            $paid = (float) ($supplier->payments_sum_amount ?? 0);
                            $due = round((float) $supplier->opening_balance + $purchased - $paid, 2);
                        @endphp
                        <tr class="hover:bg-slate-50">
                            <td class="px-5 py-3.5">
                                <a href="{{ route('suppliers.show', $supplier) }}" class="font-medium text-slate-900 hover:text-brand-600">
                                    {{ $supplier->name }}
                                </a>
                                @if ($supplier->company_name)
                                    <p class="text-xs text-slate-500">{{ $supplier->company_name }}</p>
                                @endif
                            </td>
                            <td class="px-5 py-3.5 text-slate-600">{{ $supplier->phone ?: '—' }}</td>
                            <td class="px-5 py-3.5 text-right font-medium text-slate-800">{{ number_format($purchased, 2) }}</td>
                            <td class="px-5 py-3.5 text-right text-emerald-700">{{ number_format($paid, 2) }}</td>
                            <td class="px-5 py-3.5 text-right font-semibold {{ $due > 0 ? 'text-rose-600' : 'text-slate-700' }}">
                                {{ number_format($due, 2) }}
                            </td>
                            <td class="px-5 py-3.5">
                                <span @class([
                                    'inline-flex rounded-full px-2 py-0.5 text-xs font-medium',
                                    'bg-emerald-50 text-emerald-700' => $supplier->is_active,
                                    'bg-slate-100 text-slate-600' => ! $supplier->is_active,
                                ])>{{ $supplier->is_active ? 'Active' : 'Inactive' }}</span>
                            </td>
                            <td class="px-5 py-3.5 text-right">
                                <div class="inline-flex items-center justify-end gap-1.5">
                                    <a href="{{ route('suppliers.show', $supplier) }}" title="View Ledger"
                                       class="rounded-md p-1.5 text-slate-500 hover:bg-slate-100 hover:text-brand-600">
                                        <x-icon name="eye" class="h-4 w-4" />
                                    </a>
                                    @can('suppliers.create')
                                        <a href="{{ route('suppliers.edit', $supplier) }}" title="Edit"
                                           class="rounded-md p-1.5 text-slate-500 hover:bg-slate-100 hover:text-brand-600">
                                            <x-icon name="pencil" class="h-4 w-4" />
                                        </a>
                                        <form method="POST" action="{{ route('suppliers.destroy', $supplier) }}"
                                              onsubmit="return confirm('Delete supplier {{ addslashes($supplier->name) }}?')">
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
                            <td colspan="7" class="px-5 py-12 text-center text-slate-400">
                                No suppliers found.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($suppliers->hasPages())
            <div class="border-t border-slate-200 px-5 py-3">
                {{ $suppliers->links() }}
            </div>
        @endif
    </div>
</x-app-layout>
