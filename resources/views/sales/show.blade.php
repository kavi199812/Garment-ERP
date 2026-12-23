@php($money = fn ($v) => number_format((float) $v, 2))

<x-app-layout :title="'Invoice '.$sale->invoice_no">
    <x-slot name="header">Invoice {{ $sale->invoice_no }}</x-slot>
    <x-slot name="subheader">{{ $sale->customer->name }} · {{ $sale->sale_date->format('d M Y') }}</x-slot>

    <x-slot name="actions">
        <a href="{{ route('sales.index') }}" class="inline-flex items-center gap-1.5 rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">
            <x-icon name="arrow-left" class="h-4 w-4" /> Invoices
        </a>
        <a href="{{ route('sales.print', [$sale, 'format' => 'a4']) }}" target="_blank" class="inline-flex items-center gap-1.5 rounded-lg bg-slate-900 px-3.5 py-2 text-sm font-medium text-white hover:bg-slate-800">
            <x-icon name="printer" class="h-4 w-4" /> Print A4
        </a>
        <a href="{{ route('sales.print', [$sale, 'format' => 'thermal']) }}" target="_blank" class="inline-flex items-center gap-1.5 rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">
            <x-icon name="printer" class="h-4 w-4" /> 80mm Receipt
        </a>
        @can('sales.delete')
            <form method="POST" action="{{ route('sales.destroy', $sale) }}" onsubmit="return confirm('Delete invoice {{ $sale->invoice_no }} and restore stock?')">
                @csrf
                @method('DELETE')
                <button type="submit" class="inline-flex items-center gap-1.5 rounded-lg bg-rose-600 px-3.5 py-2 text-sm font-medium text-white hover:bg-rose-500">
                    <x-icon name="trash" class="h-4 w-4" /> Delete
                </button>
            </form>
        @endcan
    </x-slot>

    <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
        <x-stat-card label="Invoice Total" :value="$money($sale->total_amount)" icon="cart" color="brand" />
        <x-stat-card label="Amount Paid" :value="$money($sale->paid_amount)" icon="banknotes" color="emerald" :hint="'Method: '.$sale->payment_method->label()" />
        <x-stat-card label="Remaining Due" :value="$money($sale->due_amount)" icon="exclamation" :color="$sale->due_amount > 0 ? 'rose' : 'sky'" :hint="'Status: '.$sale->payment_status->label()" />
    </div>

    <div class="mt-6 grid grid-cols-1 gap-6 xl:grid-cols-3">
        <div class="card overflow-hidden xl:col-span-2">
            <div class="border-b border-slate-100 px-5 py-4">
                <h2 class="font-semibold text-slate-900">Sold Items</h2>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50 text-left text-xs font-medium uppercase tracking-wider text-slate-500">
                        <tr>
                            <th class="px-5 py-3">Product</th>
                            <th class="px-5 py-3 text-right">Qty</th>
                            <th class="px-5 py-3 text-right">Unit Price</th>
                            <th class="px-5 py-3 text-right">Line Total</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 bg-white">
                        @foreach ($sale->items as $item)
                            <tr>
                                <td class="px-5 py-3">
                                    <p class="font-medium text-slate-900">{{ $item->finishedProduct->name }}</p>
                                    <p class="text-xs text-slate-400">{{ collect([$item->finishedProduct->sku, $item->finishedProduct->size, $item->finishedProduct->color])->filter()->implode(' · ') }}</p>
                                </td>
                                <td class="px-5 py-3 text-right text-slate-700">{{ number_format((float) $item->quantity, 2) }}</td>
                                <td class="px-5 py-3 text-right text-slate-600">{{ $money($item->unit_price) }}</td>
                                <td class="px-5 py-3 text-right font-semibold text-slate-900">{{ $money($item->total) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="border-t border-slate-200 bg-slate-50 px-5 py-4">
                <dl class="ml-auto max-w-xs space-y-1.5 text-sm">
                    <div class="flex justify-between"><dt class="text-slate-500">Subtotal</dt><dd>{{ $money($sale->subtotal) }}</dd></div>
                    @if ((float) $sale->discount > 0)
                        <div class="flex justify-between"><dt class="text-slate-500">Discount</dt><dd class="text-rose-600">-{{ $money($sale->discount) }}</dd></div>
                    @endif
                    <div class="flex justify-between border-t border-slate-200 pt-2 text-base font-bold text-slate-900"><dt>Grand Total</dt><dd>{{ $money($sale->total_amount) }}</dd></div>
                </dl>
            </div>
        </div>

        <div class="space-y-6">
            @if ($sale->due_amount > 0)
                @can('sales.collect_payment')
                    <form method="POST" action="{{ route('sales.collect', $sale) }}" class="card p-5 space-y-4">
                        @csrf
                        <div>
                            <h2 class="text-base font-semibold text-slate-900">Collect Due Payment</h2>
                            <p class="text-xs text-slate-500">Remaining: <strong class="text-rose-600">{{ $money($sale->due_amount) }}</strong></p>
                        </div>

                        <div>
                            <x-input-label for="amount" :value="__('Amount *')" />
                            <x-text-input id="amount" name="amount" type="number" step="0.01" min="0.01" :max="$sale->due_amount"
                                          class="mt-1 block w-full text-right font-semibold" :value="old('amount', number_format($sale->due_amount, 2, '.', ''))" required />
                            <x-input-error :messages="$errors->get('amount')" class="mt-1" />
                        </div>

                        <div>
                            <x-input-label for="payment_method" :value="__('Payment Method *')" />
                            <select id="payment_method" name="payment_method" required class="mt-1 block w-full rounded-md border-slate-300 shadow-sm sm:text-sm">
                                @foreach ($paymentMethods as $val => $label)
                                    <option value="{{ $val }}">{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <x-input-label for="notes" :value="__('Notes')" />
                            <x-text-input id="notes" name="notes" type="text" class="mt-1 block w-full" placeholder="Optional reference" />
                        </div>

                        <x-primary-button class="w-full justify-center">Collect Payment</x-primary-button>
                    </form>
                @endcan
            @endif

            @if ($sale->notes)
                <div class="card p-5 text-sm">
                    <h3 class="font-semibold text-slate-900">Notes / Collection Log</h3>
                    <p class="mt-2 whitespace-pre-line text-xs text-slate-600">{{ $sale->notes }}</p>
                </div>
            @endif
        </div>
    </div>
</x-app-layout>
