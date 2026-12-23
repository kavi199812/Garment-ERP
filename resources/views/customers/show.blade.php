@php($money = fn ($v) => number_format((float) $v, 2))

<x-app-layout :title="$customer->name">
    <x-slot name="header">{{ $customer->name }}</x-slot>
    <x-slot name="subheader">{{ collect([$customer->company_name, $customer->phone, $customer->address])->filter()->implode(' · ') ?: 'Customer account & invoice history' }}</x-slot>

    <x-slot name="actions">
        <a href="{{ route('customers.index') }}" class="inline-flex items-center gap-1.5 rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">
            <x-icon name="arrow-left" class="h-4 w-4" /> Customers
        </a>
        <a href="{{ route('customers.edit', $customer) }}" class="inline-flex items-center gap-1.5 rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">
            <x-icon name="pencil" class="h-4 w-4" /> Edit
        </a>
        <a href="{{ route('pos.create') }}" class="inline-flex items-center gap-1.5 rounded-lg bg-brand-600 px-3.5 py-2 text-sm font-medium text-white shadow-sm hover:bg-brand-500">
            <x-icon name="cart" class="h-4 w-4" /> New POS Sale
        </a>
    </x-slot>

    <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
        <x-stat-card label="Total Purchases" :value="$money($totalPurchased)" icon="cart" color="brand" :hint="'Opening balance: '.$money($customer->opening_balance)" />
        <x-stat-card label="Total Paid" :value="$money($totalPaid)" icon="banknotes" color="emerald" />
        <x-stat-card label="Current Due Balance" :value="$money($currentDue)" icon="exclamation" :color="$currentDue > 0 ? 'rose' : 'sky'" />
    </div>

    <div class="card mt-6 overflow-hidden">
        <div class="border-b border-slate-100 px-5 py-4">
            <h2 class="font-semibold text-slate-900">Invoice History</h2>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-left text-xs font-medium uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="px-5 py-3">Invoice</th>
                        <th class="px-5 py-3">Date</th>
                        <th class="px-5 py-3 text-right">Total</th>
                        <th class="px-5 py-3 text-right">Paid</th>
                        <th class="px-5 py-3 text-right">Due</th>
                        <th class="px-5 py-3">Status</th>
                        <th class="px-5 py-3 text-right">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 bg-white">
                    @forelse ($sales as $sale)
                        <tr class="hover:bg-slate-50">
                            <td class="px-5 py-3 font-semibold text-brand-600">
                                <a href="{{ route('sales.show', $sale) }}" class="hover:underline">{{ $sale->invoice_no }}</a>
                            </td>
                            <td class="px-5 py-3 text-slate-600">{{ $sale->sale_date->format('d M Y') }}</td>
                            <td class="px-5 py-3 text-right font-medium text-slate-900">{{ $money($sale->total_amount) }}</td>
                            <td class="px-5 py-3 text-right text-emerald-700">{{ $money($sale->paid_amount) }}</td>
                            <td class="px-5 py-3 text-right font-semibold {{ $sale->due_amount > 0 ? 'text-rose-600' : 'text-slate-500' }}">{{ $money($sale->due_amount) }}</td>
                            <td class="px-5 py-3">
                                <span @class([
                                    'inline-flex rounded-full px-2 py-0.5 text-xs font-medium',
                                    'bg-emerald-50 text-emerald-700' => $sale->payment_status === \App\Enums\PaymentStatus::Paid,
                                    'bg-amber-50 text-amber-700' => $sale->payment_status === \App\Enums\PaymentStatus::Partial,
                                    'bg-rose-50 text-rose-700' => $sale->payment_status === \App\Enums\PaymentStatus::Unpaid,
                                ])>{{ $sale->payment_status->label() }}</span>
                            </td>
                            <td class="px-5 py-3 text-right">
                                <a href="{{ route('sales.show', $sale) }}" class="text-xs font-medium text-brand-600 hover:underline">View</a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="px-5 py-10 text-center text-slate-400">No invoices yet for this customer.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($sales->hasPages())
            <div class="border-t border-slate-200 px-5 py-3">{{ $sales->links() }}</div>
        @endif
    </div>
</x-app-layout>
