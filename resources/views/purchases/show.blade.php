@php($money = fn ($v) => number_format((float) $v, 2))

<x-app-layout :title="'Purchase '.$purchase->reference_no">
    <x-slot name="header">Purchase Invoice {{ $purchase->reference_no }}</x-slot>
    <x-slot name="subheader">
        Supplier: {{ $purchase->supplier->name }} · Date: {{ $purchase->purchase_date->format('d M Y') }}
        @if ($purchase->supplier_invoice_no)
            · Supplier Inv #: {{ $purchase->supplier_invoice_no }}
        @endif
    </x-slot>

    <x-slot name="actions">
        <a href="{{ route('purchases.index') }}" class="inline-flex items-center gap-1.5 rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">
            <x-icon name="arrow-left" class="h-4 w-4" />
            Purchases
        </a>
        <a href="{{ route('purchases.print', $purchase) }}" target="_blank"
           class="inline-flex items-center gap-1.5 rounded-lg bg-slate-900 px-3.5 py-2 text-sm font-medium text-white shadow-sm hover:bg-slate-800">
            <x-icon name="printer" class="h-4 w-4" />
            Print A4 GRN
        </a>
        @can('purchases.delete')
            <form method="POST" action="{{ route('purchases.destroy', $purchase) }}"
                  onsubmit="return confirm('Delete purchase {{ $purchase->reference_no }}? This will reverse stock and all linked payments/expenses.')">
                @csrf
                @method('DELETE')
                <button type="submit" class="inline-flex items-center gap-1.5 rounded-lg bg-rose-600 px-3.5 py-2 text-sm font-medium text-white shadow-sm hover:bg-rose-500">
                    <x-icon name="trash" class="h-4 w-4" />
                    Delete
                </button>
            </form>
        @endcan
    </x-slot>

    {{-- Top summary cards --}}
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
        <x-stat-card label="Grand Total" :value="$money($purchase->total_amount)" icon="cube" color="brand"
                     :hint="$purchase->items->count().' material line(s)'" />
        <x-stat-card label="Total Paid" :value="$money($purchase->paid_amount)" icon="banknotes" color="emerald"
                     :hint="$purchase->payments->count().' payment(s)'" />
        <x-stat-card label="Remaining Due" :value="$money($purchase->due_amount)" icon="exclamation" :color="$purchase->due_amount > 0 ? 'rose' : 'sky'"
                     :hint="'Status: '.$purchase->payment_status->label()" />
    </div>

    <div class="mt-6 grid grid-cols-1 gap-6 xl:grid-cols-3">
        {{-- Line items + totals --}}
        <div class="card overflow-hidden xl:col-span-2">
            <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4">
                <h2 class="font-semibold text-slate-900">Received Materials (GRN)</h2>
                <span @class([
                    'inline-flex rounded-full px-2.5 py-0.5 text-xs font-medium',
                    'bg-emerald-50 text-emerald-700' => $purchase->payment_status === \App\Enums\PaymentStatus::Paid,
                    'bg-amber-50 text-amber-700' => $purchase->payment_status === \App\Enums\PaymentStatus::Partial,
                    'bg-rose-50 text-rose-700' => $purchase->payment_status === \App\Enums\PaymentStatus::Unpaid,
                ])>{{ $purchase->payment_status->label() }}</span>
            </div>

            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50 text-left text-xs font-medium uppercase tracking-wider text-slate-500">
                        <tr>
                            <th class="px-5 py-3">Raw Material</th>
                            <th class="px-5 py-3 text-right">Quantity</th>
                            <th class="px-5 py-3 text-right">Unit Cost</th>
                            <th class="px-5 py-3 text-right">Line Total</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 bg-white">
                        @foreach ($purchase->items as $item)
                            <tr>
                                <td class="px-5 py-3">
                                    <a href="{{ route('raw-materials.show', $item->rawMaterial) }}" class="font-medium text-slate-900 hover:text-brand-600">
                                        {{ $item->rawMaterial->name }}
                                    </a>
                                    <p class="font-mono text-xs text-slate-400">{{ $item->rawMaterial->sku }}</p>
                                </td>
                                <td class="px-5 py-3 text-right text-slate-700">
                                    {{ number_format((float) $item->quantity, 2) }} {{ $item->rawMaterial->unit->value }}
                                </td>
                                <td class="px-5 py-3 text-right text-slate-600">{{ $money($item->unit_cost) }}</td>
                                <td class="px-5 py-3 text-right font-semibold text-slate-900">{{ $money($item->total) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="border-t border-slate-200 bg-slate-50 px-5 py-4">
                <dl class="ml-auto max-w-xs space-y-1.5 text-sm">
                    <div class="flex justify-between"><dt class="text-slate-500">Subtotal</dt><dd class="font-medium text-slate-800">{{ $money($purchase->subtotal) }}</dd></div>
                    @if ((float) $purchase->discount > 0)
                        <div class="flex justify-between"><dt class="text-slate-500">Discount</dt><dd class="text-rose-600">-{{ $money($purchase->discount) }}</dd></div>
                    @endif
                    @if ((float) $purchase->tax > 0)
                        <div class="flex justify-between"><dt class="text-slate-500">Tax</dt><dd class="text-slate-800">{{ $money($purchase->tax) }}</dd></div>
                    @endif
                    @if ((float) $purchase->shipping_cost > 0)
                        <div class="flex justify-between"><dt class="text-slate-500">Shipping</dt><dd class="text-slate-800">{{ $money($purchase->shipping_cost) }}</dd></div>
                    @endif
                    <div class="flex justify-between border-t border-slate-200 pt-2 text-base font-semibold text-slate-900">
                        <dt>Grand Total</dt><dd>{{ $money($purchase->total_amount) }}</dd>
                    </div>
                </dl>
            </div>
        </div>

        {{-- Right column: Add Partial Payment + Metadata --}}
        <div class="space-y-6">
            @if ($purchase->due_amount > 0)
                @can('supplier_payments.manage')
                    <form method="POST" action="{{ route('purchases.payments.store', $purchase) }}" class="card p-5">
                        @csrf
                        <h2 class="text-base font-semibold text-slate-900">Settle Due / Add Payment</h2>
                        <p class="mt-0.5 text-xs text-slate-500">Remaining due: <strong class="text-rose-600">{{ $money($purchase->due_amount) }}</strong></p>

                        <div class="mt-4 space-y-4">
                            <div>
                                <x-input-label for="payment_date" :value="__('Payment Date *')" />
                                <x-text-input id="payment_date" name="payment_date" type="date" class="mt-1 block w-full"
                                              :value="old('payment_date', today()->toDateString())" required />
                                <x-input-error :messages="$errors->get('payment_date')" class="mt-1" />
                            </div>

                            <div>
                                <x-input-label for="amount" :value="__('Amount *')" />
                                <x-text-input id="amount" name="amount" type="number" step="0.01" min="0.01" :max="$purchase->due_amount"
                                              class="mt-1 block w-full text-right font-semibold"
                                              :value="old('amount', number_format($purchase->due_amount, 2, '.', ''))" required />
                                <x-input-error :messages="$errors->get('amount')" class="mt-1" />
                            </div>

                            <div>
                                <x-input-label for="payment_method" :value="__('Payment Method *')" />
                                <select id="payment_method" name="payment_method" required
                                        class="mt-1 block w-full rounded-md border-slate-300 shadow-sm focus:border-brand-500 focus:ring-brand-500 sm:text-sm">
                                    @foreach ($paymentMethods as $val => $label)
                                        <option value="{{ $val }}" @selected(old('payment_method', 'cash') === $val)>{{ $label }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <div>
                                <x-input-label for="transaction_ref" :value="__('Transaction / Cheque Ref')" />
                                <x-text-input id="transaction_ref" name="transaction_ref" type="text" class="mt-1 block w-full" :value="old('transaction_ref')" />
                            </div>

                            <div>
                                <x-input-label for="notes" :value="__('Notes')" />
                                <x-text-input id="notes" name="notes" type="text" class="mt-1 block w-full" :value="old('notes')" />
                            </div>

                            <x-primary-button class="w-full justify-center">Record Payment</x-primary-button>
                        </div>
                    </form>
                @endcan
            @endif

            <div class="card p-5 text-sm">
                <h3 class="font-semibold text-slate-900">Supplier &amp; Record Info</h3>
                <dl class="mt-3 space-y-2 text-slate-600">
                    <div class="flex justify-between gap-2">
                        <dt class="text-slate-400">Supplier</dt>
                        <dd class="text-right font-medium text-slate-800">
                            <a href="{{ route('suppliers.show', $purchase->supplier) }}" class="text-brand-600 hover:underline">{{ $purchase->supplier->name }}</a>
                        </dd>
                    </div>
                    <div class="flex justify-between gap-2">
                        <dt class="text-slate-400">Phone</dt>
                        <dd>{{ $purchase->supplier->phone ?: '—' }}</dd>
                    </div>
                    <div class="flex justify-between gap-2">
                        <dt class="text-slate-400">Due Date</dt>
                        <dd>{{ $purchase->due_date?->format('d M Y') ?: '—' }}</dd>
                    </div>
                    <div class="flex justify-between gap-2">
                        <dt class="text-slate-400">Recorded By</dt>
                        <dd>{{ $purchase->creator?->name ?? 'System' }}</dd>
                    </div>
                </dl>
                @if ($purchase->notes)
                    <p class="mt-3 border-t border-slate-100 pt-3 text-xs text-slate-500">{{ $purchase->notes }}</p>
                @endif
            </div>
        </div>
    </div>

    {{-- Payment History --}}
    <div class="card mt-6 overflow-hidden">
        <div class="border-b border-slate-100 px-5 py-4">
            <h2 class="font-semibold text-slate-900">Payment History</h2>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-left text-xs font-medium uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="px-5 py-3">Date</th>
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
                    @forelse ($purchase->payments as $payment)
                        <tr>
                            <td class="px-5 py-3 text-slate-700">{{ $payment->payment_date->format('d M Y') }}</td>
                            <td class="px-5 py-3 text-slate-600">{{ $payment->payment_method->label() }}</td>
                            <td class="px-5 py-3 text-slate-600">{{ collect([$payment->transaction_ref, $payment->notes])->filter()->implode(' — ') ?: '—' }}</td>
                            <td class="px-5 py-3 text-slate-500">{{ $payment->creator?->name ?? 'System' }}</td>
                            <td class="px-5 py-3 text-right font-semibold text-emerald-700">{{ $money($payment->amount) }}</td>
                            @can('purchases.delete')
                                <td class="px-5 py-3 text-right">
                                    <form method="POST" action="{{ route('supplier-payments.destroy', $payment) }}"
                                          onsubmit="return confirm('Reverse this payment of {{ $money($payment->amount) }}?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="text-xs font-medium text-rose-600 hover:text-rose-500">Reverse</button>
                                    </form>
                                </td>
                            @endcan
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-5 py-8 text-center text-slate-400">No payments recorded against this invoice yet.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</x-app-layout>
