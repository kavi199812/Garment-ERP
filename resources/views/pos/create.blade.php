@php
    $customersList = $customers->map(fn ($c) => [
        'id' => $c->id,
        'name' => $c->name,
        'phone' => $c->phone,
    ])->values();
@endphp

<x-app-layout title="New Sale (POS)">
    <x-slot name="header">Point of Sale (POS)</x-slot>
    <x-slot name="subheader">Next Invoice: {{ $nextInvoiceNo }} · Click products on the left to build the invoice.</x-slot>

    <x-slot name="actions">
        <a href="{{ route('sales.index') }}" class="inline-flex items-center gap-1.5 rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">
            All Invoices
        </a>
    </x-slot>

    <div x-data="{
        products: @js($products),
        customers: @js($customersList),
        search: '',
        cart: [],
        customer_id: '{{ old('customer_id', '') }}',
        customerDropdownOpen: false,
        customerSearch: '',
        discount: 0,
        payment_method: 'cash',
        paid_amount: 0,
        paidTouched: false,

        // Quick Add Customer modal state
        customerModalOpen: false,
        savingCustomer: false,
        customerError: '',
        newCustomer: { name: '', phone: '', address: '' },

        get filteredProducts() {
            const q = this.search.trim().toLowerCase();
            if (!q) return this.products;
            return this.products.filter(p =>
                p.name.toLowerCase().includes(q) ||
                p.sku.toLowerCase().includes(q) ||
                (p.size && p.size.toLowerCase().includes(q)) ||
                (p.color && p.color.toLowerCase().includes(q))
            );
        },
        addToCart(product) {
            if (product.current_stock <= 0) return;
            const existing = this.cart.find(c => c.finished_product_id === product.id);
            if (existing) {
                if (existing.quantity < product.current_stock) {
                    existing.quantity = Number((existing.quantity + 1).toFixed(3));
                }
            } else {
                this.cart.push({
                    finished_product_id: product.id,
                    name: product.name,
                    sku: product.sku,
                    size: product.size,
                    color: product.color,
                    max_stock: product.current_stock,
                    quantity: 1,
                    unit_price: product.selling_price,
                });
            }
            if (!this.paidTouched) this.paid_amount = Number(this.grandTotal.toFixed(2));
        },
        removeFromCart(idx) {
            this.cart.splice(idx, 1);
            if (!this.paidTouched) this.paid_amount = Number(this.grandTotal.toFixed(2));
        },
        clampQty(item) {
            if (item.quantity > item.max_stock) item.quantity = item.max_stock;
            if (item.quantity < 0.001) item.quantity = 1;
            if (!this.paidTouched) this.paid_amount = Number(this.grandTotal.toFixed(2));
        },
        setCreditSale() {
            if (!this.customer_id) {
                this.openCustomerModal();
                return;
            }
            this.paid_amount = 0;
            this.paidTouched = true;
        },
        openCustomerModal(prefillName = '') {
            this.customerError = '';
            this.customerDropdownOpen = false;
            this.newCustomer = { name: prefillName, phone: '', address: '' };
            this.customerModalOpen = true;
        },
        get selectedCustomerLabel() {
            if (!this.customer_id) return 'Walk-in Customer (Cash / Full Payment Only)';
            const c = this.customers.find(x => String(x.id) === String(this.customer_id));
            if (!c) return 'Walk-in Customer (Cash / Full Payment Only)';
            return c.phone ? `${c.name} (${c.phone})` : c.name;
        },
        get filteredCustomers() {
            const q = this.customerSearch.trim().toLowerCase();
            if (!q) return this.customers;
            return this.customers.filter(c =>
                c.name.toLowerCase().includes(q) ||
                (c.phone && c.phone.toLowerCase().includes(q))
            );
        },
        selectCustomer(id) {
            this.customer_id = id ? String(id) : '';
            this.customerDropdownOpen = false;
            this.customerSearch = '';
        },
        async saveQuickCustomer() {
            this.customerError = '';
            if (!this.newCustomer.name.trim()) {
                this.customerError = 'Customer name is required.';
                return;
            }
            this.savingCustomer = true;
            try {
                const res = await fetch('{{ route('customers.store') }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content,
                    },
                    body: JSON.stringify({
                        name: this.newCustomer.name.trim(),
                        phone: this.newCustomer.phone.trim() || null,
                        address: this.newCustomer.address.trim() || null,
                        is_active: true,
                    }),
                });
                const data = await res.json();
                if (!res.ok) {
                    const firstErr = data.errors ? Object.values(data.errors)[0]?.[0] : null;
                    this.customerError = firstErr || data.message || 'Could not save customer.';
                    return;
                }
                this.customers.push(data);
                this.customers.sort((a, b) => a.name.localeCompare(b.name));
                this.customer_id = String(data.id);
                this.customerModalOpen = false;
            } catch (e) {
                this.customerError = 'Network error while saving customer.';
            } finally {
                this.savingCustomer = false;
            }
        },
        get subtotal() {
            return this.cart.reduce((sum, i) => sum + ((Number(i.quantity) || 0) * (Number(i.unit_price) || 0)), 0);
        },
        get grandTotal() {
            return Math.max(0, this.subtotal - (Number(this.discount) || 0));
        },
        get dueAmount() {
            return Math.max(0, Number((this.grandTotal - (Number(this.paid_amount) || 0)).toFixed(2)));
        },
        get changeAmount() {
            return Math.max(0, Number(((Number(this.paid_amount) || 0) - this.grandTotal).toFixed(2)));
        },
        get walkInCreditBlocked() {
            return this.cart.length > 0 && this.dueAmount > 0 && !this.customer_id;
        },
        fmt(n) {
            return (Number(n) || 0).toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        }
    }" @keydown.escape.window="customerModalOpen = false" class="grid grid-cols-1 gap-6 lg:grid-cols-12">

        {{-- Left Panel: Searchable Product Grid --}}
        <div class="space-y-4 lg:col-span-7">
            <div class="card p-4">
                <div class="relative">
                    <x-icon name="search" class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" />
                    <input type="text" x-model="search" placeholder="Search finished garments by name, SKU, size, or color..."
                           class="w-full rounded-lg border-slate-300 pl-9 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500" autofocus>
                </div>
            </div>

            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 xl:grid-cols-3">
                <template x-for="p in filteredProducts" :key="p.id">
                    <button type="button" @click="addToCart(p)" :disabled="p.current_stock <= 0"
                            class="card flex flex-col justify-between p-4 text-left transition hover:border-brand-400 hover:shadow-md disabled:cursor-not-allowed disabled:opacity-50 disabled:hover:border-slate-200">
                        <div>
                            <div class="flex items-start justify-between gap-2">
                                <p class="font-semibold text-slate-900" x-text="p.name"></p>
                                <span class="shrink-0 rounded-full px-2 py-0.5 text-[11px] font-semibold"
                                      :class="p.current_stock <= 0 ? 'bg-rose-100 text-rose-700' : 'bg-emerald-50 text-emerald-700'"
                                      x-text="p.current_stock <= 0 ? 'Out' : `${p.current_stock} ${p.unit}`"></span>
                            </div>
                            <p class="mt-0.5 font-mono text-[11px] text-slate-400" x-text="p.sku"></p>
                            <p class="mt-1 text-xs text-slate-500" x-show="p.size || p.color"
                               x-text="[p.size, p.color].filter(Boolean).join(' / ')"></p>
                        </div>
                        <div class="mt-3 flex items-center justify-between border-t border-slate-100 pt-2.5">
                            <span class="text-sm font-bold text-brand-600" x-text="fmt(p.selling_price)"></span>
                            <span class="text-xs font-medium text-slate-400" x-text="p.current_stock > 0 ? '+ Add' : 'No stock'"></span>
                        </div>
                    </button>
                </template>
            </div>

            <div x-show="filteredProducts.length === 0" x-cloak class="card py-12 text-center text-sm text-slate-400">
                No finished products match your search.
            </div>
        </div>

        {{-- Right Panel: Active Cart / Checkout --}}
        <form method="POST" action="{{ route('pos.store') }}" class="card flex h-fit flex-col overflow-hidden lg:col-span-5">
            @csrf

            <div class="border-b border-slate-100 bg-slate-50 px-5 py-3.5">
                <div class="flex items-center justify-between">
                    <h2 class="font-semibold text-slate-900">Active Invoice Cart</h2>
                    <span class="rounded-full bg-brand-100 px-2.5 py-0.5 text-xs font-semibold text-brand-700" x-text="`${cart.length} item(s)`"></span>
                </div>
            </div>

            {{-- Cart items --}}
            <div class="max-h-80 divide-y divide-slate-100 overflow-y-auto px-5 py-2">
                <template x-if="cart.length === 0">
                    <div class="py-12 text-center text-sm text-slate-400">
                        Cart is empty. Click a product on the left to add it.
                    </div>
                </template>

                <template x-for="(item, idx) in cart" :key="item.finished_product_id">
                    <div class="py-3">
                        <input type="hidden" :name="`items[${idx}][finished_product_id]`" :value="item.finished_product_id">
                        <div class="flex items-start justify-between gap-2">
                            <div class="min-w-0">
                                <p class="truncate text-sm font-medium text-slate-900" x-text="item.name"></p>
                                <p class="text-[11px] text-slate-400" x-text="[item.sku, item.size, item.color].filter(Boolean).join(' · ') + ` (Max: ${item.max_stock})`"></p>
                            </div>
                            <button type="button" @click="removeFromCart(idx)" class="text-slate-400 hover:text-rose-600">
                                <x-icon name="x" class="h-4 w-4" />
                            </button>
                        </div>

                        <div class="mt-2 grid grid-cols-3 items-center gap-2">
                            <div>
                                <label class="block text-[10px] uppercase text-slate-400">Qty</label>
                                <input type="number" step="0.001" min="0.001" :max="item.max_stock" required
                                       :name="`items[${idx}][quantity]`" x-model.number="item.quantity" @change="clampQty(item)"
                                       class="w-full rounded-md border-slate-300 py-1 text-right text-xs font-semibold shadow-sm focus:border-brand-500 focus:ring-brand-500">
                            </div>
                            <div>
                                <label class="block text-[10px] uppercase text-slate-400">Unit Price</label>
                                <input type="number" step="0.01" min="0" required
                                       :name="`items[${idx}][unit_price]`" x-model.number="item.unit_price"
                                       @input="if (!paidTouched) paid_amount = Number(grandTotal.toFixed(2))"
                                       class="w-full rounded-md border-slate-300 py-1 text-right text-xs shadow-sm focus:border-brand-500 focus:ring-brand-500">
                            </div>
                            <div class="text-right">
                                <span class="block text-[10px] uppercase text-slate-400">Total</span>
                                <span class="text-sm font-semibold text-slate-900" x-text="fmt((Number(item.quantity)||0) * (Number(item.unit_price)||0))"></span>
                            </div>
                        </div>
                    </div>
                </template>
            </div>

            {{-- Customer & Payment Controls --}}
            <div class="space-y-3 border-t border-slate-200 bg-slate-50/70 p-5 text-sm">
                <div class="relative" @click.outside="customerDropdownOpen = false">
                    <div class="mb-1 flex items-center justify-between">
                        <label class="text-xs font-medium text-slate-600">Customer <span class="text-slate-400">(Required for Credit Sale)</span></label>
                        @can('customers.manage')
                            <button type="button" @click="openCustomerModal()"
                                    class="inline-flex items-center gap-1 text-xs font-semibold text-brand-600 hover:text-brand-500">
                                <x-icon name="plus" class="h-3.5 w-3.5" /> Quick Add
                            </button>
                        @endcan
                    </div>

                    <input type="hidden" name="customer_id" :value="customer_id">

                    {{-- Select2-style trigger button --}}
                    <button type="button"
                            @click="customerDropdownOpen = !customerDropdownOpen; if (customerDropdownOpen) $nextTick(() => $refs.customerSearchInput?.focus())"
                            :class="walkInCreditBlocked ? 'border-rose-500 ring-1 ring-rose-500' : 'border-slate-300'"
                            class="flex w-full items-center justify-between gap-2 rounded-lg border bg-white px-3 py-2 text-left text-sm shadow-sm hover:border-slate-400 focus:border-brand-500 focus:outline-none focus:ring-1 focus:ring-brand-500">
                        <span class="truncate" :class="customer_id ? 'font-medium text-slate-900' : 'text-slate-600'" x-text="selectedCustomerLabel"></span>
                        <span class="flex shrink-0 items-center gap-1">
                            <span x-show="customer_id" @click.stop="selectCustomer('')" title="Clear to Walk-in"
                                  class="rounded p-0.5 text-slate-400 hover:bg-slate-100 hover:text-slate-600">
                                <x-icon name="x" class="h-3.5 w-3.5" />
                            </span>
                            <x-icon name="chevron-down" class="h-4 w-4 text-slate-400 transition-transform" x-bind:class="customerDropdownOpen && 'rotate-180'" />
                        </span>
                    </button>

                    {{-- Searchable dropdown panel --}}
                    <div x-cloak x-show="customerDropdownOpen" x-transition
                         class="absolute left-0 right-0 z-30 mt-1 overflow-hidden rounded-lg border border-slate-200 bg-white shadow-xl">
                        <div class="border-b border-slate-100 p-2">
                            <div class="relative">
                                <x-icon name="search" class="pointer-events-none absolute left-2.5 top-1/2 h-3.5 w-3.5 -translate-y-1/2 text-slate-400" />
                                <input x-ref="customerSearchInput" type="text" x-model="customerSearch"
                                       placeholder="Search customer by name or phone..."
                                       class="w-full rounded-md border-slate-300 py-1.5 pl-8 pr-2 text-xs shadow-sm focus:border-brand-500 focus:ring-brand-500">
                            </div>
                        </div>

                        <ul class="max-h-52 divide-y divide-slate-50 overflow-y-auto py-1 text-sm">
                            <li x-show="!customerSearch.trim() || 'walk-in customer'.includes(customerSearch.trim().toLowerCase())">
                                <button type="button" @click="selectCustomer('')"
                                        :class="!customer_id ? 'bg-brand-50 font-semibold text-brand-700' : 'text-slate-600 hover:bg-slate-50'"
                                        class="flex w-full items-center justify-between px-3 py-2 text-left text-xs">
                                    <span>Walk-in Customer (Cash / Full Payment Only)</span>
                                </button>
                            </li>
                            <template x-for="c in filteredCustomers" :key="c.id">
                                <li>
                                    <button type="button" @click="selectCustomer(c.id)"
                                            :class="String(customer_id) === String(c.id) ? 'bg-brand-600 font-semibold text-white' : 'text-slate-800 hover:bg-slate-50'"
                                            class="flex w-full items-center justify-between px-3 py-2 text-left text-xs">
                                        <span x-text="c.name"></span>
                                        <span class="font-mono text-[11px]"
                                              :class="String(customer_id) === String(c.id) ? 'text-brand-100' : 'text-slate-400'"
                                              x-text="c.phone || ''"></span>
                                    </button>
                                </li>
                            </template>
                            <li x-show="filteredCustomers.length === 0" class="px-3 py-3 text-center text-xs text-slate-400">
                                No customer found.
                                @can('customers.manage')
                                    <button type="button" @click="openCustomerModal(customerSearch.trim())"
                                            class="mt-1.5 block w-full rounded-md bg-brand-50 py-1.5 font-semibold text-brand-700 hover:bg-brand-100">
                                        + Quick Add "<span x-text="customerSearch.trim()"></span>"
                                    </button>
                                @endcan
                            </li>
                        </ul>
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="mb-1 block text-xs font-medium text-slate-600">Discount</label>
                        <input type="number" name="discount" step="0.01" min="0" x-model.number="discount"
                               @input="if (!paidTouched) paid_amount = Number(grandTotal.toFixed(2))"
                               class="w-full rounded-lg border-slate-300 text-right text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-medium text-slate-600">Payment Method</label>
                        <select name="payment_method" x-model="payment_method" class="w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">
                            <option value="cash">Cash</option>
                            <option value="bank_transfer">Bank Transfer</option>
                            <option value="card">Card</option>
                        </select>
                    </div>
                </div>

                <div>
                    <div class="mb-1 flex items-center justify-between">
                        <label class="text-xs font-medium text-slate-600">Paid Amount</label>
                        <div class="flex gap-2 text-xs">
                            <button type="button" @click="paid_amount = Number(grandTotal.toFixed(2)); paidTouched = true"
                                    class="font-medium text-brand-600 hover:underline">Full Paid</button>
                            <span class="text-slate-300">·</span>
                            <button type="button" @click="setCreditSale()"
                                    class="font-medium text-amber-700 hover:underline">Credit Sale (0)</button>
                        </div>
                    </div>
                    <input type="number" name="paid_amount" step="0.01" min="0" x-model.number="paid_amount" @input="paidTouched = true"
                           class="w-full rounded-lg border-slate-300 text-right text-base font-bold shadow-sm focus:border-brand-500 focus:ring-brand-500">
                </div>

                {{-- Walk-in Credit Warning --}}
                <div x-show="walkInCreditBlocked" x-cloak class="rounded-lg border border-rose-200 bg-rose-50 px-3 py-2 text-xs text-rose-700">
                    <strong>Credit sale not allowed for Walk-in Customer.</strong> Select a customer above or click
                    @can('customers.manage')
                        <button type="button" @click="openCustomerModal()" class="font-semibold underline">+ Quick Add</button>
                    @else
                        <strong>Customers</strong>
                    @endcan
                    to continue.
                </div>

                <dl class="space-y-1.5 border-t border-slate-200 pt-3">
                    <div class="flex justify-between text-slate-600"><dt>Subtotal</dt><dd x-text="fmt(subtotal)"></dd></div>
                    <div class="flex justify-between text-base font-bold text-slate-900"><dt>Grand Total</dt><dd x-text="fmt(grandTotal)"></dd></div>
                    <div class="flex justify-between font-semibold" :class="dueAmount > 0 ? 'text-rose-600' : 'text-emerald-700'">
                        <dt x-text="changeAmount > 0 ? 'Change' : (dueAmount > 0 ? 'Credit / Due Balance' : 'Due Balance')"></dt>
                        <dd x-text="changeAmount > 0 ? fmt(changeAmount) : fmt(dueAmount)"></dd>
                    </div>
                </dl>

                <button type="submit" :disabled="cart.length === 0 || walkInCreditBlocked"
                        class="mt-2 w-full rounded-lg bg-brand-600 px-4 py-3 text-sm font-semibold text-white shadow hover:bg-brand-500 disabled:cursor-not-allowed disabled:opacity-40"
                        x-text="dueAmount > 0 && customer_id ? 'Complete Credit Sale & Generate Invoice' : 'Complete Sale & Generate Invoice'">
                </button>
            </div>
        </form>

        {{-- Quick Add Customer Modal --}}
        @can('customers.manage')
            <div x-cloak x-show="customerModalOpen" class="fixed inset-0 z-50 flex items-center justify-center p-4" role="dialog" aria-modal="true">
                <div x-show="customerModalOpen" x-transition.opacity @click="customerModalOpen = false" class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm"></div>

                <div x-show="customerModalOpen" x-transition class="relative z-10 w-full max-w-md overflow-hidden rounded-xl bg-white shadow-2xl">
                    <div class="flex items-center justify-between border-b border-slate-200 px-5 py-4">
                        <h3 class="text-base font-semibold text-slate-900">Quick Add Customer</h3>
                        <button type="button" @click="customerModalOpen = false" class="rounded-md p-1 text-slate-400 hover:bg-slate-100 hover:text-slate-600">
                            <x-icon name="x" class="h-5 w-5" />
                        </button>
                    </div>

                    <div class="space-y-4 p-5">
                        <div x-show="customerError" x-cloak class="rounded-lg border border-rose-200 bg-rose-50 px-3 py-2 text-xs text-rose-700" x-text="customerError"></div>

                        <div>
                            <label class="block text-sm font-medium text-slate-700">Customer Name *</label>
                            <input type="text" x-model="newCustomer.name" @keydown.enter.prevent="saveQuickCustomer()"
                                   placeholder="e.g. Nimal Textiles"
                                   class="mt-1 block w-full rounded-md border-slate-300 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-slate-700">Phone</label>
                            <input type="text" x-model="newCustomer.phone" @keydown.enter.prevent="saveQuickCustomer()"
                                   placeholder="e.g. 077-1234567"
                                   class="mt-1 block w-full rounded-md border-slate-300 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-slate-700">Address</label>
                            <textarea rows="2" x-model="newCustomer.address" placeholder="Optional address"
                                      class="mt-1 block w-full rounded-md border-slate-300 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500"></textarea>
                        </div>
                    </div>

                    <div class="flex items-center justify-end gap-2 border-t border-slate-100 bg-slate-50 px-5 py-3.5">
                        <button type="button" @click="customerModalOpen = false" class="rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">Cancel</button>
                        <button type="button" @click="saveQuickCustomer()" :disabled="savingCustomer"
                                class="rounded-lg bg-brand-600 px-4 py-2 text-sm font-semibold text-white hover:bg-brand-500 disabled:opacity-50"
                                x-text="savingCustomer ? 'Saving...' : 'Save & Select'"></button>
                    </div>
                </div>
            </div>
        @endcan
    </div>
</x-app-layout>
