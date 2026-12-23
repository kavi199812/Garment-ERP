<x-app-layout title="Expenses">
    <x-slot name="header">Expenses Ledger</x-slot>
    <x-slot name="subheader">Track manual operating expenses alongside auto-synced supplier payments and payroll outflows.</x-slot>

    <x-slot name="actions">
        @can('expenses.create')
            <a href="{{ route('expense-categories.index') }}" class="inline-flex items-center gap-1.5 rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">
                Categories
            </a>
            <a href="{{ route('expenses.create') }}" class="inline-flex items-center gap-1.5 rounded-lg bg-brand-600 px-3.5 py-2 text-sm font-medium text-white shadow-sm hover:bg-brand-500">
                <x-icon name="plus" class="h-4 w-4" /> Add Manual Expense
            </a>
        @endcan
    </x-slot>

    <div class="mb-6 grid grid-cols-1 gap-4 sm:grid-cols-3">
        <x-stat-card label="Filtered Total Expenses" :value="number_format($totalAmount, 2)" icon="banknotes" color="rose" :hint="$expenses->total().' record(s)'" />
    </div>

    <form method="GET" action="{{ route('expenses.index') }}" class="card mb-6 p-4">
        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-5">
            <div>
                <select name="expense_category_id" class="w-full rounded-lg border-slate-300 text-sm shadow-sm">
                    <option value="">All Categories</option>
                    @foreach ($categories as $cat)
                        <option value="{{ $cat->id }}" @selected(($filters['expense_category_id'] ?? '') == $cat->id)>{{ $cat->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <select name="source" class="w-full rounded-lg border-slate-300 text-sm shadow-sm">
                    <option value="">All Sources</option>
                    <option value="manual" @selected(($filters['source'] ?? '') === 'manual')>Manual</option>
                    <option value="supplier_payment" @selected(($filters['source'] ?? '') === 'supplier_payment')>Auto: Supplier Payment</option>
                    @if ($canViewPayroll)
                        <option value="payroll" @selected(($filters['source'] ?? '') === 'payroll')>Auto: Payroll</option>
                    @endif
                </select>
            </div>
            <div><input type="date" name="from" value="{{ $filters['from'] ?? '' }}" class="w-full rounded-lg border-slate-300 text-sm shadow-sm"></div>
            <div><input type="date" name="to" value="{{ $filters['to'] ?? '' }}" class="w-full rounded-lg border-slate-300 text-sm shadow-sm"></div>
            <div class="flex items-center gap-2">
                <button type="submit" class="rounded-lg bg-slate-900 px-4 py-2 text-sm font-medium text-white hover:bg-slate-800">Filter</button>
                @if (collect($filters)->filter()->isNotEmpty())
                    <a href="{{ route('expenses.index') }}" class="rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-600 hover:bg-slate-50">Reset</a>
                @endif
            </div>
        </div>
    </form>

    <div class="card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-left text-xs font-medium uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="px-5 py-3">Date</th>
                        <th class="px-5 py-3">Category</th>
                        <th class="px-5 py-3">Title / Notes</th>
                        <th class="px-5 py-3">Source</th>
                        <th class="px-5 py-3 text-right">Amount</th>
                        <th class="px-5 py-3 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 bg-white">
                    @forelse ($expenses as $expense)
                        <tr class="hover:bg-slate-50">
                            <td class="px-5 py-3.5 text-slate-600">{{ $expense->expense_date->format('d M Y') }}</td>
                            <td class="px-5 py-3.5 font-medium text-slate-800">{{ $expense->category->name }}</td>
                            <td class="px-5 py-3.5">
                                <p class="font-medium text-slate-900">{{ $expense->title }}</p>
                                @if ($expense->description)
                                    <p class="text-xs text-slate-400">{{ $expense->description }}</p>
                                @endif
                            </td>
                            <td class="px-5 py-3.5">
                                <span @class([
                                    'inline-flex rounded-full px-2.5 py-0.5 text-xs font-medium',
                                    'bg-slate-100 text-slate-700' => ! $expense->isAutoSynced(),
                                    'bg-brand-50 text-brand-700' => $expense->reference_type === 'payroll',
                                    'bg-sky-50 text-sky-700' => $expense->reference_type === 'supplier_payment',
                                ])>{{ $expense->sourceLabel() }}</span>
                            </td>
                            <td class="px-5 py-3.5 text-right font-semibold text-rose-600">{{ number_format((float) $expense->amount, 2) }}</td>
                            <td class="px-5 py-3.5 text-right">
                                @if ($expense->isAutoSynced())
                                    <span class="text-xs text-slate-400">Manage in source</span>
                                @else
                                    <div class="inline-flex items-center justify-end gap-1.5">
                                        @can('expenses.create')
                                            <a href="{{ route('expenses.edit', $expense) }}" class="rounded-md p-1.5 text-slate-500 hover:bg-slate-100 hover:text-brand-600">
                                                <x-icon name="pencil" class="h-4 w-4" />
                                            </a>
                                        @endcan
                                        @can('expenses.delete')
                                            <form method="POST" action="{{ route('expenses.destroy', $expense) }}" onsubmit="return confirm('Delete this manual expense?')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="rounded-md p-1.5 text-slate-500 hover:bg-rose-50 hover:text-rose-600">
                                                    <x-icon name="trash" class="h-4 w-4" />
                                                </button>
                                            </form>
                                        @endcan
                                    </div>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-5 py-12 text-center text-slate-400">No expenses found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($expenses->hasPages())
            <div class="border-t border-slate-200 px-5 py-3">{{ $expenses->links() }}</div>
        @endif
    </div>
</x-app-layout>
