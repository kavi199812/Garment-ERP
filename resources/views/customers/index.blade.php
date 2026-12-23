<x-app-layout title="Customers">
    <x-slot name="header">Customers</x-slot>
    <x-slot name="subheader">Manage wholesale &amp; retail customers, sales history, and receivable balances.</x-slot>

    <x-slot name="actions">
        <a href="{{ route('customers.create') }}"
           class="inline-flex items-center gap-1.5 rounded-lg bg-brand-600 px-3.5 py-2 text-sm font-medium text-white shadow-sm hover:bg-brand-500">
            <x-icon name="plus" class="h-4 w-4" />
            Add Customer
        </a>
    </x-slot>

    <form method="GET" action="{{ route('customers.index') }}" class="card mb-6 p-4">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center">
            <div class="relative flex-1">
                <x-icon name="search" class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" />
                <input type="text" name="search" value="{{ $search }}" placeholder="Search by name, company, or phone..."
                       class="w-full rounded-lg border-slate-300 pl-9 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">
            </div>
            <button type="submit" class="rounded-lg bg-slate-900 px-4 py-2 text-sm font-medium text-white hover:bg-slate-800">Search</button>
            @if ($search !== '')
                <a href="{{ route('customers.index') }}" class="rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-600 hover:bg-slate-50">Reset</a>
            @endif
        </div>
    </form>

    <div class="card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-left text-xs font-medium uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="px-5 py-3">Customer</th>
                        <th class="px-5 py-3">Phone</th>
                        <th class="px-5 py-3 text-right">Total Purchases</th>
                        <th class="px-5 py-3 text-right">Total Paid</th>
                        <th class="px-5 py-3 text-right">Current Due</th>
                        <th class="px-5 py-3 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 bg-white">
                    @forelse ($customers as $customer)
                        @php
                            $billed = (float) ($customer->sales_sum_total_amount ?? 0);
                            $paid = (float) ($customer->sales_sum_paid_amount ?? 0);
                            $due = round((float) $customer->opening_balance + $billed - $paid, 2);
                        @endphp
                        <tr class="hover:bg-slate-50">
                            <td class="px-5 py-3.5">
                                <a href="{{ route('customers.show', $customer) }}" class="font-medium text-slate-900 hover:text-brand-600">
                                    {{ $customer->name }}
                                </a>
                                @if ($customer->company_name)
                                    <p class="text-xs text-slate-400">{{ $customer->company_name }}</p>
                                @endif
                            </td>
                            <td class="px-5 py-3.5 text-slate-600">{{ $customer->phone ?: '—' }}</td>
                            <td class="px-5 py-3.5 text-right font-medium text-slate-800">{{ number_format($billed, 2) }}</td>
                            <td class="px-5 py-3.5 text-right text-emerald-700">{{ number_format($paid, 2) }}</td>
                            <td class="px-5 py-3.5 text-right font-semibold {{ $due > 0 ? 'text-rose-600' : 'text-slate-600' }}">{{ number_format($due, 2) }}</td>
                            <td class="px-5 py-3.5 text-right">
                                <div class="inline-flex items-center justify-end gap-1.5">
                                    <a href="{{ route('customers.show', $customer) }}" title="View Ledger" class="rounded-md p-1.5 text-slate-500 hover:bg-slate-100 hover:text-brand-600">
                                        <x-icon name="eye" class="h-4 w-4" />
                                    </a>
                                    <a href="{{ route('customers.edit', $customer) }}" title="Edit" class="rounded-md p-1.5 text-slate-500 hover:bg-slate-100 hover:text-brand-600">
                                        <x-icon name="pencil" class="h-4 w-4" />
                                    </a>
                                    <form method="POST" action="{{ route('customers.destroy', $customer) }}" onsubmit="return confirm('Delete customer {{ addslashes($customer->name) }}?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" title="Delete" class="rounded-md p-1.5 text-slate-500 hover:bg-rose-50 hover:text-rose-600">
                                            <x-icon name="trash" class="h-4 w-4" />
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-5 py-12 text-center text-slate-400">No customers found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($customers->hasPages())
            <div class="border-t border-slate-200 px-5 py-3">{{ $customers->links() }}</div>
        @endif
    </div>
</x-app-layout>
