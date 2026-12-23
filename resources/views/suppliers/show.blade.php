@php($money = fn ($v) => number_format((float) $v, 2))

<x-app-layout :title="$supplier->name">
    <x-slot name="header">{{ $supplier->name }}</x-slot>
    <x-slot name="subheader">
        {{ collect([$supplier->company_name, $supplier->phone, $supplier->address])->filter()->implode(' · ') ?: 'Supplier ledger and payment history' }}
    </x-slot>

    <x-slot name="actions">
        <a href="{{ route('suppliers.index') }}" class="inline-flex items-center gap-1.5 rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">
            <x-icon name="arrow-left" class="h-4 w-4" />
            Suppliers
        </a>
        @can('suppliers.edit')
            <a href="{{ route('suppliers.edit', $supplier) }}" class="inline-flex items-center gap-1.5 rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">
                <x-icon name="pencil" class="h-4 w-4" />
                Edit
            </a>
            <a href="{{ route('purchases.create', ['supplier_id' => $supplier->id]) }}" class="inline-flex items-center gap-1.5 rounded-lg bg-brand-600 px-3.5 py-2 text-sm font-medium text-white shadow-sm hover:bg-brand-500">
                <x-icon name="plus" class="h-4 w-4" />
                New Purchase
            </a>
        @endcan
    </x-slot>

    {{-- Summary KPIs --}}
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
        <x-stat-card label="Total Purchased" :value="$money($totalPurchased)" icon="cube" color="brand"
                     :hint="'Opening balance: '.$money($supplier->opening_balance)" />
        <x-stat-card label="Total Paid" :value="$money($totalPaid)" icon="banknotes" color="emerald"
                     :hint="$payments->total().' payment(s) recorded'" />
        <x-stat-card label="Current Due Balance" :value="$money($currentDue)" icon="exclamation" :color="$currentDue > 0 ? 'rose' : 'sky'"
                     :hint="$currentDue > 0 ? 'Payable to supplier' : 'Settled'" />
    </div>

    @if ($supplier->notes)
        <div class="card mt-6 p-4 text-sm text-slate-600">
            <span class="font-medium text-slate-800">Notes:</span> {{ $supplier->notes }}
        </div>
    @endif

    {{-- Purchase Invoices --}}
    <div class="card mt-6 overflow-hidden">
        <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4">
            <h2 class="font-semibold text-slate-900">Purchase Invoices</h2>
            <span class="text-xs text-slate-500">{{ $purchases->total() }} total</span>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-left text-xs font-medium uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="px-5 py-3">GRN / Ref</th>
                        <th class="px-5 py-3">Supplier Inv #</th>
                        <th class="px-5 py-3">Date</th>
                        <th class="px-5 py-3 text-right">Total</th>
                        <th class="px-5 py-3 text-right">Paid</th>
                        <th class="px-5 py-3 text-right">Due</th>
                        <th class="px-5 py-3">Status</th>
                        <th class="px-5 py-3 text-right">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 bg-white">
                    @forelse ($purchases as $purchase)
                        <tr class="hover:bg-slate-50">
                            <td class="px-5 py-3 font-medium text-brand-600">
                                <a href="{{ route('purchases.show', $purchase) }}" class="hover:underline">{{ $purchase->reference_no }}</a>
                            </td>
                            <td class="px-5 py-3 text-slate-600">{{ $purchase->supplier_invoice_no ?: '—' }}</td>
                            <td class="px-5 py-3 text-slate-600">{{ $purchase->purchase_date->format('d M Y') }}</td>
                            <td class="px-5 py-3 text-right font-medium text-slate-900">{{ $money($purchase->total_amount) }}</td>
                            <td class="px-5 py-3 text-right text-emerald-700">{{ $money($purchase->paid_amount) }}</td>
                            <td class="px-5 py-3 text-right font-semibold {{ $purchase->due_amount > 0 ? 'text-rose-600' : 'text-slate-600' }}">
                                {{ $money($purchase->due_amount) }}
                            </td>
                            <td class="px-5 py-3">
                                <span @class([
                                    'inline-flex rounded-full px-2 py-0.5 text-xs font-medium',
                                    'bg-emerald-50 text-emerald-700' => $purchase->payment_status === \App\Enums\PaymentStatus::Paid,
                                    'bg-amber-50 text-amber-700' => $purchase->payment_status === \App\Enums\PaymentStatus::Partial,
                                    'bg-rose-50 text-rose-700' => $purchase->payment_status === \App\Enums\PaymentStatus::Unpaid,
                                ])>{{ $purchase->payment_status->label() }}</span>
                            </td>
                            <td class="px-5 py-3 text-right">
                                <a href="{{ route('purchases.show', $purchase) }}" class="text-xs font-medium text-brand-600 hover:text-brand-500">
                                    {{ $purchase->due_amount > 0 ? 'View / Pay' : 'View' }}
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="px-5 py-10 text-center text-slate-400">No purchase invoices recorded for this supplier yet.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($purchases->hasPages())
            <div class="border-t border-slate-200 px-5 py-3">{{ $purchases->links() }}</div>
        @endif
    </div>

    {{-- Payment History --}}
    <div class="card mt-6 overflow-hidden">
        <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4">
            <h2 class="font-semibold text-slate-900">Payment History</h2>
            <span class="text-xs text-slate-500">{{ $payments->total() }} total</span>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-left text-xs font-medium uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="px-5 py-3">Date</th>
                        <th class="px-5 py-3">Invoice</th>
                        <th class="px-5 py-3">Method</th>
                        <th class="px-5 py-3">Ref / Notes</th>
                        <th class="px-5 py-3">Recorded By</th>
                        <th class="px-5 py-3 text-right">Amount</th>
                        @can('purchases.delete')
                            <th class="px-5 py-3 text-right">Action</th>
                        @endcan
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 bg-white">
                    @forelse ($payments as $payment)
                        <tr class="hover:bg-slate-50">
                            <td class="px-5 py-3 text-slate-700">{{ $payment->payment_date->format('d M Y') }}</td>
                            <td class="px-5 py-3">
                                @if ($payment->purchase)
                                    <a href="{{ route('purchases.show', $payment->purchase) }}" class="font-medium text-brand-600 hover:underline">
                                        {{ $payment->purchase->reference_no }}
                                    </a>
                                @else
                                    <span class="text-slate-400">On-account</span>
                                @endif
                            </td>
                            <td class="px-5 py-3 text-slate-600">{{ $payment->payment_method->label() }}</td>
                            <td class="px-5 py-3 text-slate-600">
                                {{ collect([$payment->transaction_ref, $payment->notes])->filter()->implode(' — ') ?: '—' }}
                            </td>
                            <td class="px-5 py-3 text-slate-500">{{ $payment->creator?->name ?? 'System' }}</td>
                            <td class="px-5 py-3 text-right font-semibold text-emerald-700">{{ $money($payment->amount) }}</td>
                            @can('purchases.delete')
                                <td class="px-5 py-3 text-right">
                                    <form method="POST" action="{{ route('supplier-payments.destroy', $payment) }}"
                                          onsubmit="return confirm('Reverse this payment of {{ $money($payment->amount) }}? This will also remove the linked expense entry.')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="text-xs font-medium text-rose-600 hover:text-rose-500">Reverse</button>
                                    </form>
                                </td>
                            @endcan
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-5 py-10 text-center text-slate-400">No payments recorded yet.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($payments->hasPages())
            <div class="border-t border-slate-200 px-5 py-3">{{ $payments->links() }}</div>
        @endif
    </div>
</x-app-layout>
