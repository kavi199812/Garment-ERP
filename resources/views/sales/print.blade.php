@php($money = fn ($v) => number_format((float) $v, 2))
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Invoice {{ $sale->invoice_no }} · {{ config('app.name') }}</title>
    @vite(['resources/css/app.css'])
    <style>
        @if ($format === 'thermal')
            @page { size: 80mm auto; margin: 3mm; }
        @else
            @page { size: A4; margin: 14mm; }
        @endif
    </style>
</head>
<body class="bg-slate-100 font-sans text-slate-800 antialiased print:bg-white">

    {{-- Controls --}}
    <div class="mx-auto flex max-w-[210mm] items-center justify-between px-4 py-4 print:hidden">
        <a href="{{ route('sales.show', $sale) }}" class="text-sm font-medium text-slate-600 hover:text-slate-900">&larr; Back to Invoice</a>
        <div class="flex items-center gap-2">
            <a href="{{ route('sales.print', [$sale, 'format' => 'a4']) }}"
               class="rounded-lg border px-3 py-1.5 text-xs font-medium {{ $format === 'a4' ? 'border-slate-900 bg-slate-900 text-white' : 'border-slate-300 bg-white text-slate-700' }}">A4 Invoice</a>
            <a href="{{ route('sales.print', [$sale, 'format' => 'thermal']) }}"
               class="rounded-lg border px-3 py-1.5 text-xs font-medium {{ $format === 'thermal' ? 'border-slate-900 bg-slate-900 text-white' : 'border-slate-300 bg-white text-slate-700' }}">80mm Thermal</a>
            <button type="button" onclick="window.print()" class="rounded-lg bg-brand-600 px-4 py-1.5 text-xs font-semibold text-white hover:bg-brand-500">Print</button>
        </div>
    </div>

    @if ($format === 'thermal')
        {{-- 80mm Thermal Receipt Layout --}}
        <div class="mx-auto mb-10 w-[80mm] bg-white p-4 font-mono text-xs text-slate-900 shadow-lg print:m-0 print:w-full print:p-0 print:shadow-none">
            <div class="border-b border-dashed border-slate-400 pb-2 text-center">
                <p class="text-sm font-bold uppercase">{{ config('app.name') }}</p>
                <p>SALES RECEIPT</p>
                <p>{{ $sale->invoice_no }}</p>
                <p>{{ $sale->sale_date->format('d M Y') }} · {{ $sale->created_at->format('H:i') }}</p>
            </div>

            <div class="border-b border-dashed border-slate-400 py-2">
                <p>Customer: {{ $sale->customer->name }}</p>
                <p>Payment: {{ $sale->payment_method->label() }} ({{ $sale->payment_status->label() }})</p>
            </div>

            <table class="w-full border-b border-dashed border-slate-400 py-2">
                <thead>
                    <tr class="border-b border-slate-300 text-left">
                        <th class="py-1">Item</th>
                        <th class="py-1 text-right">Qty</th>
                        <th class="py-1 text-right">Amt</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($sale->items as $item)
                        <tr>
                            <td class="py-1 pr-1">{{ $item->finishedProduct->name }}</td>
                            <td class="py-1 text-right">{{ (float) $item->quantity }}</td>
                            <td class="py-1 text-right">{{ $money($item->total) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>

            <div class="space-y-1 py-2">
                <div class="flex justify-between"><span>Subtotal:</span><span>{{ $money($sale->subtotal) }}</span></div>
                @if ((float) $sale->discount > 0)
                    <div class="flex justify-between"><span>Discount:</span><span>-{{ $money($sale->discount) }}</span></div>
                @endif
                <div class="flex justify-between border-t border-slate-900 pt-1 text-sm font-bold"><span>TOTAL:</span><span>{{ $money($sale->total_amount) }}</span></div>
                <div class="flex justify-between"><span>Paid:</span><span>{{ $money($sale->paid_amount) }}</span></div>
                @if ($sale->due_amount > 0)
                    <div class="flex justify-between font-bold"><span>Due:</span><span>{{ $money($sale->due_amount) }}</span></div>
                @elseif ((float) $sale->change_amount > 0)
                    <div class="flex justify-between"><span>Change:</span><span>{{ $money($sale->change_amount) }}</span></div>
                @endif
            </div>

            <p class="mt-3 border-t border-dashed border-slate-400 pt-2 text-center text-[10px]">Thank you for your business!</p>
        </div>
    @else
        {{-- A4 Invoice Layout --}}
        <div class="mx-auto mb-10 max-w-[210mm] rounded-lg bg-white p-8 shadow-lg print:m-0 print:max-w-none print:rounded-none print:p-0 print:shadow-none">
            <div class="flex items-start justify-between border-b-2 border-slate-900 pb-6">
                <div>
                    <h1 class="text-2xl font-bold text-slate-900">{{ config('app.name') }}</h1>
                    <p class="mt-1 text-xs uppercase tracking-widest text-slate-500">Sales Invoice</p>
                </div>
                <div class="text-right text-sm">
                    <p class="text-lg font-bold text-slate-900">{{ $sale->invoice_no }}</p>
                    <p class="text-slate-600">Date: {{ $sale->sale_date->format('d M Y') }}</p>
                    <p class="text-slate-600">Status: <strong class="uppercase">{{ $sale->payment_status->label() }}</strong></p>
                </div>
            </div>

            <div class="mt-6 grid grid-cols-2 gap-6 text-sm">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wider text-slate-400">Billed To</p>
                    <p class="mt-1 font-semibold text-slate-900">{{ $sale->customer->name }}</p>
                    @if ($sale->customer->phone)
                        <p class="text-slate-600">Phone: {{ $sale->customer->phone }}</p>
                    @endif
                    @if ($sale->customer->address)
                        <p class="text-slate-600">{{ $sale->customer->address }}</p>
                    @endif
                </div>
                <div class="text-right">
                    <p class="text-xs font-semibold uppercase tracking-wider text-slate-400">Payment Method</p>
                    <p class="mt-1 font-medium text-slate-800">{{ $sale->payment_method->label() }}</p>
                    <p class="mt-1 text-xs text-slate-500">Issued by: {{ $sale->creator?->name ?? 'System' }}</p>
                </div>
            </div>

            <table class="mt-8 w-full border-collapse text-sm">
                <thead>
                    <tr class="border-y border-slate-300 bg-slate-50 text-left text-xs font-semibold uppercase tracking-wider text-slate-600">
                        <th class="px-3 py-2.5">#</th>
                        <th class="px-3 py-2.5">Garment</th>
                        <th class="px-3 py-2.5 text-right">Qty</th>
                        <th class="px-3 py-2.5 text-right">Unit Price</th>
                        <th class="px-3 py-2.5 text-right">Total</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200">
                    @foreach ($sale->items as $idx => $item)
                        <tr>
                            <td class="px-3 py-2.5 text-slate-500">{{ $idx + 1 }}</td>
                            <td class="px-3 py-2.5">
                                <p class="font-medium text-slate-900">{{ $item->finishedProduct->name }}</p>
                                <p class="text-xs text-slate-500">{{ collect([$item->finishedProduct->sku, $item->finishedProduct->size, $item->finishedProduct->color])->filter()->implode(' · ') }}</p>
                            </td>
                            <td class="px-3 py-2.5 text-right">{{ number_format((float) $item->quantity, 2) }}</td>
                            <td class="px-3 py-2.5 text-right">{{ $money($item->unit_price) }}</td>
                            <td class="px-3 py-2.5 text-right font-medium text-slate-900">{{ $money($item->total) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>

            <div class="mt-6 flex justify-end">
                <dl class="w-72 space-y-1.5 text-sm">
                    <div class="flex justify-between"><dt class="text-slate-500">Subtotal</dt><dd>{{ $money($sale->subtotal) }}</dd></div>
                    @if ((float) $sale->discount > 0)
                        <div class="flex justify-between"><dt class="text-slate-500">Discount</dt><dd>-{{ $money($sale->discount) }}</dd></div>
                    @endif
                    <div class="flex justify-between border-t border-slate-900 pt-2 text-base font-bold text-slate-900"><dt>Grand Total</dt><dd>{{ $money($sale->total_amount) }}</dd></div>
                    <div class="flex justify-between"><dt class="text-slate-600">Paid</dt><dd>{{ $money($sale->paid_amount) }}</dd></div>
                    <div class="flex justify-between border-t border-slate-200 pt-1.5 font-bold"><dt>Balance Due</dt><dd>{{ $money($sale->due_amount) }}</dd></div>
                </dl>
            </div>
        </div>
    @endif
</body>
</html>
