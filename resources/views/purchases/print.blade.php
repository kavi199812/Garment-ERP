@php($money = fn ($v) => number_format((float) $v, 2))
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>GRN {{ $purchase->reference_no }} · {{ config('app.name') }}</title>
    @vite(['resources/css/app.css'])
    <style>
        @page { size: A4; margin: 14mm; }
    </style>
</head>
<body class="bg-slate-100 font-sans text-slate-800 antialiased print:bg-white">

    {{-- Action bar (hidden when printing) --}}
    <div class="mx-auto flex max-w-[210mm] items-center justify-between px-4 py-4 print:hidden">
        <a href="{{ route('purchases.show', $purchase) }}" class="text-sm font-medium text-slate-600 hover:text-slate-900">&larr; Back to Purchase</a>
        <button type="button" onclick="window.print()"
                class="inline-flex items-center gap-2 rounded-lg bg-slate-900 px-4 py-2 text-sm font-medium text-white shadow hover:bg-slate-800">
            Print A4 Invoice / GRN
        </button>
    </div>

    {{-- A4 Sheet --}}
    <div class="mx-auto mb-10 max-w-[210mm] rounded-lg bg-white p-8 shadow-lg print:m-0 print:max-w-none print:rounded-none print:p-0 print:shadow-none">
        {{-- Header --}}
        <div class="flex items-start justify-between border-b-2 border-slate-900 pb-6">
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-slate-900">{{ config('app.name', 'Garment ERP') }}</h1>
                <p class="mt-1 text-xs uppercase tracking-widest text-slate-500">Goods Received Note / Purchase Invoice</p>
            </div>
            <div class="text-right text-sm">
                <p class="text-lg font-bold text-slate-900">{{ $purchase->reference_no }}</p>
                @if ($purchase->supplier_invoice_no)
                    <p class="text-slate-600">Supplier Inv #: {{ $purchase->supplier_invoice_no }}</p>
                @endif
                <p class="text-slate-600">Date: {{ $purchase->purchase_date->format('d M Y') }}</p>
                @if ($purchase->due_date)
                    <p class="text-slate-600">Due Date: {{ $purchase->due_date->format('d M Y') }}</p>
                @endif
            </div>
        </div>

        {{-- Supplier & Status --}}
        <div class="mt-6 grid grid-cols-2 gap-6 text-sm">
            <div>
                <p class="text-xs font-semibold uppercase tracking-wider text-slate-400">Supplier</p>
                <p class="mt-1 font-semibold text-slate-900">{{ $purchase->supplier->name }}</p>
                @if ($purchase->supplier->company_name)
                    <p class="text-slate-600">{{ $purchase->supplier->company_name }}</p>
                @endif
                @if ($purchase->supplier->phone)
                    <p class="text-slate-600">Phone: {{ $purchase->supplier->phone }}</p>
                @endif
                @if ($purchase->supplier->address)
                    <p class="text-slate-600">{{ $purchase->supplier->address }}</p>
                @endif
            </div>
            <div class="text-right">
                <p class="text-xs font-semibold uppercase tracking-wider text-slate-400">Payment Status</p>
                <p class="mt-1 inline-block rounded border border-slate-300 px-2.5 py-0.5 text-xs font-semibold uppercase tracking-wider text-slate-800">
                    {{ $purchase->payment_status->label() }}
                </p>
                <p class="mt-2 text-xs text-slate-500">Recorded by: {{ $purchase->creator?->name ?? 'System' }}</p>
            </div>
        </div>

        {{-- Items Table --}}
        <table class="mt-8 w-full border-collapse text-sm">
            <thead>
                <tr class="border-y border-slate-300 bg-slate-50 text-left text-xs font-semibold uppercase tracking-wider text-slate-600">
                    <th class="px-3 py-2.5">#</th>
                    <th class="px-3 py-2.5">Material</th>
                    <th class="px-3 py-2.5">SKU</th>
                    <th class="px-3 py-2.5 text-right">Qty</th>
                    <th class="px-3 py-2.5 text-right">Unit Cost</th>
                    <th class="px-3 py-2.5 text-right">Total</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-200">
                @foreach ($purchase->items as $idx => $item)
                    <tr>
                        <td class="px-3 py-2.5 text-slate-500">{{ $idx + 1 }}</td>
                        <td class="px-3 py-2.5 font-medium text-slate-900">{{ $item->rawMaterial->name }}</td>
                        <td class="px-3 py-2.5 font-mono text-xs text-slate-600">{{ $item->rawMaterial->sku }}</td>
                        <td class="px-3 py-2.5 text-right text-slate-700">{{ number_format((float) $item->quantity, 2) }} {{ $item->rawMaterial->unit->value }}</td>
                        <td class="px-3 py-2.5 text-right text-slate-700">{{ $money($item->unit_cost) }}</td>
                        <td class="px-3 py-2.5 text-right font-medium text-slate-900">{{ $money($item->total) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        {{-- Totals --}}
        <div class="mt-6 flex justify-end">
            <dl class="w-72 space-y-1.5 text-sm">
                <div class="flex justify-between"><dt class="text-slate-500">Subtotal</dt><dd class="font-medium">{{ $money($purchase->subtotal) }}</dd></div>
                @if ((float) $purchase->discount > 0)
                    <div class="flex justify-between"><dt class="text-slate-500">Discount</dt><dd>-{{ $money($purchase->discount) }}</dd></div>
                @endif
                @if ((float) $purchase->tax > 0)
                    <div class="flex justify-between"><dt class="text-slate-500">Tax</dt><dd>{{ $money($purchase->tax) }}</dd></div>
                @endif
                @if ((float) $purchase->shipping_cost > 0)
                    <div class="flex justify-between"><dt class="text-slate-500">Shipping</dt><dd>{{ $money($purchase->shipping_cost) }}</dd></div>
                @endif
                <div class="flex justify-between border-t border-slate-900 pt-2 text-base font-bold text-slate-900">
                    <dt>Grand Total</dt><dd>{{ $money($purchase->total_amount) }}</dd>
                </div>
                <div class="flex justify-between text-slate-700"><dt>Paid Amount</dt><dd>{{ $money($purchase->paid_amount) }}</dd></div>
                <div class="flex justify-between border-t border-slate-200 pt-1.5 font-bold text-slate-900">
                    <dt>Balance Due</dt><dd>{{ $money($purchase->due_amount) }}</dd>
                </div>
            </dl>
        </div>

        @if ($purchase->notes)
            <div class="mt-6 rounded border border-slate-200 p-3 text-xs text-slate-600">
                <span class="font-semibold text-slate-800">Notes:</span> {{ $purchase->notes }}
            </div>
        @endif

        {{-- Signatures --}}
        <div class="mt-16 grid grid-cols-3 gap-8 pt-6 text-center text-xs text-slate-500">
            <div><div class="border-t border-slate-400 pt-2">Received By (Store)</div></div>
            <div><div class="border-t border-slate-400 pt-2">Supplier Signature</div></div>
            <div><div class="border-t border-slate-400 pt-2">Authorised By</div></div>
        </div>
    </div>
</body>
</html>
