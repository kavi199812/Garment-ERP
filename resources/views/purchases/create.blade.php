@php
    $initialItems = old('items', [['raw_material_id' => '', 'quantity' => 1, 'unit_cost' => 0]]);
@endphp

<x-app-layout title="New Purchase Invoice">
    <x-slot name="header">New Purchase Invoice (GRN)</x-slot>
    <x-slot name="subheader">Reference: {{ $nextReferenceNo }} · Stock and cash outflows update automatically on save.</x-slot>

    <x-slot name="actions">
        <a href="{{ route('purchases.index') }}" class="inline-flex items-center gap-1.5 rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">
            <x-icon name="arrow-left" class="h-4 w-4" />
            Back to Purchases
        </a>
    </x-slot>

    <form method="POST" action="{{ route('purchases.store') }}"
          x-data="{
              materials: @js($rawMaterials),
              items: @js($initialItems).map(r => ({
                  raw_material_id: r.raw_material_id ? String(r.raw_material_id) : '',
                  quantity: Number(r.quantity) || 0,
                  unit_cost: Number(r.unit_cost) || 0,
              })),
              discount: {{ (float) old('discount', 0) }},
              tax: {{ (float) old('tax', 0) }},
              shipping_cost: {{ (float) old('shipping_cost', 0) }},
              paid_amount: {{ (float) old('paid_amount', 0) }},

              addRow() {
                  this.items.push({ raw_material_id: '', quantity: 1, unit_cost: 0 });
              },
              removeRow(index) {
                  if (this.items.length > 1) this.items.splice(index, 1);
              },
              onMaterialChange(row) {
                  const mat = this.materials.find(m => String(m.id) === String(row.raw_material_id));
                  if (mat && (!row.unit_cost || Number(row.unit_cost) === 0) && mat.average_cost > 0) {
                      row.unit_cost = Number(mat.average_cost);
                  }
              },
              materialUnit(id) {
                  const mat = this.materials.find(m => String(m.id) === String(id));
                  return mat ? mat.unit : '';
              },
              lineTotal(row) {
                  return (Number(row.quantity) || 0) * (Number(row.unit_cost) || 0);
              },
              get subtotal() {
                  return this.items.reduce((sum, r) => sum + this.lineTotal(r), 0);
              },
              get grandTotal() {
                  return Math.max(0, this.subtotal - (Number(this.discount) || 0) + (Number(this.tax) || 0) + (Number(this.shipping_cost) || 0));
              },
              get dueAmount() {
                  return Math.max(0, this.grandTotal - (Number(this.paid_amount) || 0));
              },
              get statusLabel() {
                  const paid = Number(this.paid_amount) || 0;
                  if (paid <= 0) return 'Unpaid';
                  if (paid >= this.grandTotal && this.grandTotal > 0) return 'Paid';
                  return 'Partial';
              },
              fmt(n) {
                  return (Number(n) || 0).toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 });
              }
          }"
          class="space-y-6">
        @csrf

        {{-- Invoice Header --}}
        <div class="card p-6">
            <h2 class="mb-4 text-sm font-semibold uppercase tracking-wider text-slate-500">Invoice Details</h2>
            <div class="grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-4">
                <div class="sm:col-span-2">
                    <x-input-label for="supplier_id" :value="__('Supplier *')" />
                    <select id="supplier_id" name="supplier_id" required
                            class="mt-1 block w-full rounded-md border-slate-300 shadow-sm focus:border-brand-500 focus:ring-brand-500 sm:text-sm">
                        <option value="">Select a supplier...</option>
                        @foreach ($suppliers as $supplier)
                            <option value="{{ $supplier->id }}" @selected(old('supplier_id', request('supplier_id')) == $supplier->id)>
                                {{ $supplier->name }}{{ $supplier->company_name ? " ({$supplier->company_name})" : '' }}
                            </option>
                        @endforeach
                    </select>
                    <x-input-error :messages="$errors->get('supplier_id')" class="mt-1.5" />
                </div>

                <div>
                    <x-input-label for="supplier_invoice_no" :value="__('Supplier Invoice #')" />
                    <x-text-input id="supplier_invoice_no" name="supplier_invoice_no" type="text" class="mt-1 block w-full"
                                  :value="old('supplier_invoice_no')" placeholder="e.g. SUP-8841" />
                    <x-input-error :messages="$errors->get('supplier_invoice_no')" class="mt-1.5" />
                </div>

                <div>
                    <x-input-label for="purchase_date" :value="__('Purchase Date *')" />
                    <x-text-input id="purchase_date" name="purchase_date" type="date" class="mt-1 block w-full"
                                  :value="old('purchase_date', today()->toDateString())" required />
                    <x-input-error :messages="$errors->get('purchase_date')" class="mt-1.5" />
                </div>

                <div>
                    <x-input-label for="due_date" :value="__('Payment Due Date')" />
                    <x-text-input id="due_date" name="due_date" type="date" class="mt-1 block w-full" :value="old('due_date')" />
                    <x-input-error :messages="$errors->get('due_date')" class="mt-1.5" />
                </div>

                <div class="sm:col-span-3">
                    <x-input-label for="notes" :value="__('Notes / Remarks')" />
                    <x-text-input id="notes" name="notes" type="text" class="mt-1 block w-full" :value="old('notes')" placeholder="Optional delivery or quality notes..." />
                </div>
            </div>
        </div>

        {{-- Line Items --}}
        <div class="card overflow-hidden">
            <div class="flex items-center justify-between border-b border-slate-100 px-6 py-4">
                <div>
                    <h2 class="text-sm font-semibold uppercase tracking-wider text-slate-500">Raw Material Items</h2>
                    <p class="text-xs text-slate-400">Each item will increment inventory stock and log a stock movement.</p>
                </div>
                <button type="button" @click="addRow()"
                        class="inline-flex items-center gap-1.5 rounded-lg bg-slate-900 px-3 py-1.5 text-xs font-medium text-white hover:bg-slate-800">
                    <x-icon name="plus" class="h-3.5 w-3.5" />
                    Add Row
                </button>
            </div>

            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50 text-left text-xs font-medium uppercase tracking-wider text-slate-500">
                        <tr>
                            <th class="px-5 py-3">Raw Material *</th>
                            <th class="w-40 px-4 py-3 text-right">Quantity *</th>
                            <th class="w-44 px-4 py-3 text-right">Unit Price *</th>
                            <th class="w-40 px-4 py-3 text-right">Line Total</th>
                            <th class="w-14 px-3 py-3"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 bg-white">
                        <template x-for="(row, index) in items" :key="index">
                            <tr>
                                <td class="px-5 py-3">
                                    <select :name="`items[${index}][raw_material_id]`" x-model="row.raw_material_id" @change="onMaterialChange(row)" required
                                            class="block w-full rounded-md border-slate-300 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">
                                        <option value="">Select raw material...</option>
                                        <template x-for="m in materials" :key="m.id">
                                            <option :value="String(m.id)" x-text="`${m.name} (${m.sku}) — Stock: ${m.current_stock} ${m.unit}`"></option>
                                        </template>
                                    </select>
                                </td>
                                <td class="px-4 py-3">
                                    <div class="relative">
                                        <input type="number" step="0.001" min="0.001" required
                                               :name="`items[${index}][quantity]`" x-model.number="row.quantity"
                                               class="block w-full rounded-md border-slate-300 pr-14 text-right text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">
                                        <span class="pointer-events-none absolute right-2.5 top-1/2 -translate-y-1/2 text-xs text-slate-400" x-text="materialUnit(row.raw_material_id)"></span>
                                    </div>
                                </td>
                                <td class="px-4 py-3">
                                    <input type="number" step="0.01" min="0" required
                                           :name="`items[${index}][unit_cost]`" x-model.number="row.unit_cost"
                                           class="block w-full rounded-md border-slate-300 text-right text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">
                                </td>
                                <td class="px-4 py-3 text-right font-semibold text-slate-900" x-text="fmt(lineTotal(row))"></td>
                                <td class="px-3 py-3 text-center">
                                    <button type="button" @click="removeRow(index)" :disabled="items.length === 1"
                                            class="rounded-md p-1.5 text-slate-400 hover:bg-rose-50 hover:text-rose-600 disabled:cursor-not-allowed disabled:opacity-30"
                                            title="Remove row">
                                        <x-icon name="trash" class="h-4 w-4" />
                                    </button>
                                </td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Totals & Payment --}}
        <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
            {{-- Payment box --}}
            <div class="card p-6">
                <h2 class="mb-4 text-sm font-semibold uppercase tracking-wider text-slate-500">Initial Payment (Optional)</h2>
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <x-input-label for="paid_amount" :value="__('Paid Amount')" />
                        <input id="paid_amount" name="paid_amount" type="number" step="0.01" min="0" :max="grandTotal.toFixed(2)"
                               x-model.number="paid_amount"
                               class="mt-1 block w-full rounded-md border-slate-300 text-right font-semibold shadow-sm focus:border-brand-500 focus:ring-brand-500 sm:text-sm">
                        <div class="mt-1.5 flex gap-2">
                            <button type="button" @click="paid_amount = Number(grandTotal.toFixed(2))" class="text-xs font-medium text-brand-600 hover:text-brand-500">Pay Full</button>
                            <span class="text-slate-300">·</span>
                            <button type="button" @click="paid_amount = 0" class="text-xs font-medium text-slate-500 hover:text-slate-700">Credit (0)</button>
                        </div>
                        <x-input-error :messages="$errors->get('paid_amount')" class="mt-1" />
                    </div>

                    <div>
                        <x-input-label for="payment_method" :value="__('Payment Method')" />
                        <select id="payment_method" name="payment_method"
                                class="mt-1 block w-full rounded-md border-slate-300 shadow-sm focus:border-brand-500 focus:ring-brand-500 sm:text-sm">
                            @foreach ($paymentMethods as $val => $label)
                                <option value="{{ $val }}" @selected(old('payment_method', 'cash') === $val)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="sm:col-span-2">
                        <x-input-label for="transaction_ref" :value="__('Transaction / Cheque Ref')" />
                        <x-text-input id="transaction_ref" name="transaction_ref" type="text" class="mt-1 block w-full" :value="old('transaction_ref')" placeholder="Optional bank / cheque reference" />
                    </div>
                </div>
                <p class="mt-4 text-xs text-slate-400">
                    If paid amount &gt; 0, a Supplier Payment and a matching "Raw Materials" Expense entry are created automatically.
                </p>
            </div>

            {{-- Summary box --}}
            <div class="card p-6">
                <h2 class="mb-4 text-sm font-semibold uppercase tracking-wider text-slate-500">Summary</h2>
                <dl class="space-y-3 text-sm">
                    <div class="flex items-center justify-between">
                        <dt class="text-slate-600">Subtotal</dt>
                        <dd class="font-medium text-slate-900" x-text="fmt(subtotal)"></dd>
                    </div>
                    <div class="flex items-center justify-between gap-4">
                        <dt class="text-slate-600">Discount</dt>
                        <dd class="w-36">
                            <input type="number" name="discount" step="0.01" min="0" x-model.number="discount"
                                   class="block w-full rounded-md border-slate-300 py-1 text-right text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">
                        </dd>
                    </div>
                    <div class="flex items-center justify-between gap-4">
                        <dt class="text-slate-600">Tax</dt>
                        <dd class="w-36">
                            <input type="number" name="tax" step="0.01" min="0" x-model.number="tax"
                                   class="block w-full rounded-md border-slate-300 py-1 text-right text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">
                        </dd>
                    </div>
                    <div class="flex items-center justify-between gap-4">
                        <dt class="text-slate-600">Shipping</dt>
                        <dd class="w-36">
                            <input type="number" name="shipping_cost" step="0.01" min="0" x-model.number="shipping_cost"
                                   class="block w-full rounded-md border-slate-300 py-1 text-right text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">
                        </dd>
                    </div>

                    <div class="flex items-center justify-between border-t border-slate-200 pt-3 text-base font-semibold text-slate-900">
                        <dt>Grand Total</dt>
                        <dd x-text="fmt(grandTotal)"></dd>
                    </div>

                    <div class="flex items-center justify-between text-emerald-700">
                        <dt>Paid Now</dt>
                        <dd class="font-medium" x-text="fmt(paid_amount)"></dd>
                    </div>

                    <div class="flex items-center justify-between rounded-lg bg-slate-50 px-3 py-2.5 font-semibold">
                        <dt class="flex items-center gap-2 text-slate-700">
                            <span>Due Balance</span>
                            <span class="rounded-full px-2 py-0.5 text-xs font-medium"
                                  :class="{
                                      'bg-emerald-100 text-emerald-700': statusLabel === 'Paid',
                                      'bg-amber-100 text-amber-700': statusLabel === 'Partial',
                                      'bg-rose-100 text-rose-700': statusLabel === 'Unpaid',
                                  }"
                                  x-text="statusLabel"></span>
                        </dt>
                        <dd :class="dueAmount > 0 ? 'text-rose-600' : 'text-emerald-700'" x-text="fmt(dueAmount)"></dd>
                    </div>
                </dl>

                <div class="mt-6 flex items-center justify-end gap-3 border-t border-slate-100 pt-4">
                    <a href="{{ route('purchases.index') }}" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">Cancel</a>
                    <x-primary-button>Save Purchase Invoice</x-primary-button>
                </div>
            </div>
        </div>
    </form>
</x-app-layout>
