@php
    $initialItems = old('items', [['raw_material_id' => '', 'quantity' => 1, 'unit_cost' => 0]]);
    $suppliersList = $suppliers->map(fn ($s) => [
        'id' => $s->id,
        'name' => $s->name,
        'company_name' => $s->company_name,
        'phone' => $s->phone,
    ])->values();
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
              suppliers: @js($suppliersList),
              supplier_id: '{{ old('supplier_id', request('supplier_id', '')) }}',
              supplierDropdownOpen: false,
              supplierSearch: '',
              supplierModalOpen: false,
              savingSupplier: false,
              supplierError: '',
              newSupplier: { name: '', company_name: '', phone: '', address: '' },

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

              get selectedSupplierLabel() {
                  if (!this.supplier_id) return 'Select a supplier...';
                  const s = this.suppliers.find(x => String(x.id) === String(this.supplier_id));
                  if (!s) return 'Select a supplier...';
                  return s.company_name ? `${s.name} (${s.company_name})` : s.name;
              },
              get filteredSuppliers() {
                  const q = this.supplierSearch.trim().toLowerCase();
                  if (!q) return this.suppliers;
                  return this.suppliers.filter(s =>
                      s.name.toLowerCase().includes(q) ||
                      (s.company_name && s.company_name.toLowerCase().includes(q)) ||
                      (s.phone && s.phone.toLowerCase().includes(q))
                  );
              },
              selectSupplier(id) {
                  this.supplier_id = id ? String(id) : '';
                  this.supplierDropdownOpen = false;
                  this.supplierSearch = '';
              },
              openSupplierModal(prefillName = '') {
                  this.supplierError = '';
                  this.supplierDropdownOpen = false;
                  this.newSupplier = { name: prefillName, company_name: '', phone: '', address: '' };
                  this.supplierModalOpen = true;
              },
              async saveQuickSupplier() {
                  this.supplierError = '';
                  if (!this.newSupplier.name.trim()) {
                      this.supplierError = 'Supplier name is required.';
                      return;
                  }
                  this.savingSupplier = true;
                  try {
                      const res = await fetch('{{ route('suppliers.store') }}', {
                          method: 'POST',
                          headers: {
                              'Content-Type': 'application/json',
                              'Accept': 'application/json',
                              'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content,
                          },
                          body: JSON.stringify({
                              name: this.newSupplier.name.trim(),
                              company_name: this.newSupplier.company_name.trim() || null,
                              phone: this.newSupplier.phone.trim() || null,
                              address: this.newSupplier.address.trim() || null,
                              is_active: true,
                          }),
                      });
                      const data = await res.json();
                      if (!res.ok) {
                          const firstErr = data.errors ? Object.values(data.errors)[0]?.[0] : null;
                          this.supplierError = firstErr || data.message || 'Could not save supplier.';
                          return;
                      }
                      this.suppliers.push(data);
                      this.suppliers.sort((a, b) => a.name.localeCompare(b.name));
                      this.supplier_id = String(data.id);
                      this.supplierModalOpen = false;
                  } catch (e) {
                      this.supplierError = 'Network error while saving supplier.';
                  } finally {
                      this.savingSupplier = false;
                  }
              },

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
                <div class="relative sm:col-span-2" @click.outside="supplierDropdownOpen = false">
                    <div class="flex items-center justify-between">
                        <x-input-label for="supplier_id" :value="__('Supplier *')" />
                        @can('suppliers.create')
                            <button type="button" @click="openSupplierModal()"
                                    class="inline-flex items-center gap-1 text-xs font-semibold text-brand-600 hover:text-brand-500">
                                <x-icon name="plus" class="h-3.5 w-3.5" /> Quick Add
                            </button>
                        @endcan
                    </div>

                    <input type="hidden" name="supplier_id" :value="supplier_id">

                    <button type="button"
                            @click="supplierDropdownOpen = !supplierDropdownOpen; if (supplierDropdownOpen) $nextTick(() => $refs.supplierSearchInput?.focus())"
                            class="mt-1 flex w-full items-center justify-between gap-2 rounded-md border border-slate-300 bg-white px-3 py-2 text-left text-sm shadow-sm hover:border-slate-400 focus:border-brand-500 focus:outline-none focus:ring-1 focus:ring-brand-500">
                        <span class="truncate" :class="supplier_id ? 'font-medium text-slate-900' : 'text-slate-400'" x-text="selectedSupplierLabel"></span>
                        <x-icon name="chevron-down" class="h-4 w-4 shrink-0 text-slate-400 transition-transform" x-bind:class="supplierDropdownOpen && 'rotate-180'" />
                    </button>

                    <div x-cloak x-show="supplierDropdownOpen" x-transition
                         class="absolute left-0 right-0 z-30 mt-1 overflow-hidden rounded-lg border border-slate-200 bg-white shadow-xl">
                        <div class="border-b border-slate-100 p-2">
                            <div class="relative">
                                <x-icon name="search" class="pointer-events-none absolute left-2.5 top-1/2 h-3.5 w-3.5 -translate-y-1/2 text-slate-400" />
                                <input x-ref="supplierSearchInput" type="text" x-model="supplierSearch"
                                       placeholder="Search supplier by name, company, or phone..."
                                       class="w-full rounded-md border-slate-300 py-1.5 pl-8 pr-2 text-xs shadow-sm focus:border-brand-500 focus:ring-brand-500">
                            </div>
                        </div>

                        <ul class="max-h-56 divide-y divide-slate-50 overflow-y-auto py-1 text-sm">
                            <template x-for="s in filteredSuppliers" :key="s.id">
                                <li>
                                    <button type="button" @click="selectSupplier(s.id)"
                                            :class="String(supplier_id) === String(s.id) ? 'bg-brand-600 font-semibold text-white' : 'text-slate-800 hover:bg-slate-50'"
                                            class="flex w-full items-center justify-between px-3 py-2 text-left text-xs">
                                        <span>
                                            <span x-text="s.name"></span>
                                            <span x-show="s.company_name" class="ml-1 opacity-75" x-text="`(${s.company_name})`"></span>
                                        </span>
                                        <span class="font-mono text-[11px]"
                                              :class="String(supplier_id) === String(s.id) ? 'text-brand-100' : 'text-slate-400'"
                                              x-text="s.phone || ''"></span>
                                    </button>
                                </li>
                            </template>
                            <li x-show="filteredSuppliers.length === 0" class="px-3 py-3 text-center text-xs text-slate-400">
                                No supplier found.
                                @can('suppliers.create')
                                    <button type="button" @click="openSupplierModal(supplierSearch.trim())"
                                            class="mt-1.5 block w-full rounded-md bg-brand-50 py-1.5 font-semibold text-brand-700 hover:bg-brand-100">
                                        + Quick Add "<span x-text="supplierSearch.trim()"></span>"
                                    </button>
                                @endcan
                            </li>
                        </ul>
                    </div>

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

        {{-- Quick Add Supplier Modal --}}
        @can('suppliers.create')
            <div x-cloak x-show="supplierModalOpen" @keydown.escape.window="supplierModalOpen = false" class="fixed inset-0 z-50 flex items-center justify-center p-4" role="dialog" aria-modal="true">
                <div x-show="supplierModalOpen" x-transition.opacity @click="supplierModalOpen = false" class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm"></div>

                <div x-show="supplierModalOpen" x-transition class="relative z-10 w-full max-w-md overflow-hidden rounded-xl bg-white shadow-2xl">
                    <div class="flex items-center justify-between border-b border-slate-200 px-5 py-4">
                        <h3 class="text-base font-semibold text-slate-900">Quick Add Supplier</h3>
                        <button type="button" @click="supplierModalOpen = false" class="rounded-md p-1 text-slate-400 hover:bg-slate-100 hover:text-slate-600">
                            <x-icon name="x" class="h-5 w-5" />
                        </button>
                    </div>

                    <div class="space-y-4 p-5">
                        <div x-show="supplierError" x-cloak class="rounded-lg border border-rose-200 bg-rose-50 px-3 py-2 text-xs text-rose-700" x-text="supplierError"></div>

                        <div>
                            <label class="block text-sm font-medium text-slate-700">Supplier Name *</label>
                            <input type="text" x-model="newSupplier.name" @keydown.enter.prevent="saveQuickSupplier()"
                                   placeholder="e.g. Ceylon Fabrics"
                                   class="mt-1 block w-full rounded-md border-slate-300 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-slate-700">Company Name</label>
                            <input type="text" x-model="newSupplier.company_name" @keydown.enter.prevent="saveQuickSupplier()"
                                   placeholder="Optional company name"
                                   class="mt-1 block w-full rounded-md border-slate-300 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-slate-700">Phone</label>
                            <input type="text" x-model="newSupplier.phone" @keydown.enter.prevent="saveQuickSupplier()"
                                   placeholder="e.g. 011-2345678"
                                   class="mt-1 block w-full rounded-md border-slate-300 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-slate-700">Address</label>
                            <textarea rows="2" x-model="newSupplier.address" placeholder="Optional address"
                                      class="mt-1 block w-full rounded-md border-slate-300 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500"></textarea>
                        </div>
                    </div>

                    <div class="flex items-center justify-end gap-2 border-t border-slate-100 bg-slate-50 px-5 py-3.5">
                        <button type="button" @click="supplierModalOpen = false" class="rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">Cancel</button>
                        <button type="button" @click="saveQuickSupplier()" :disabled="savingSupplier"
                                class="rounded-lg bg-brand-600 px-4 py-2 text-sm font-semibold text-white hover:bg-brand-500 disabled:opacity-50"
                                x-text="savingSupplier ? 'Saving...' : 'Save & Select'"></button>
                    </div>
                </div>
            </div>
        @endcan
    </form>
</x-app-layout>
