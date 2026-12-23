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
        search: '',
        cart: [],
        customer_id: '',
        discount: 0,
        payment_method: 'cash',
        paid_amount: 0,
        paidTouched: false,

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
        get subtotal() {
            return this.cart.reduce((sum, i) => sum + ((Number(i.quantity) || 0) * (Number(i.unit_price) || 0)), 0);
        },
        get grandTotal() {
            return Math.max(0, this.subtotal - (Number(this.discount) || 0));
        },
        get dueAmount() {
            return Math.max(0, this.grandTotal - (Number(this.paid_amount) || 0));
        },
        get changeAmount() {
            return Math.max(0, (Number(this.paid_amount) || 0) - this.grandTotal);
        },
        fmt(n) {
            return (Number(n) || 0).toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        }
    }" class="grid grid-cols-1 gap-6 lg:grid-cols-12">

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
                <div>
                    <label class="mb-1 block text-xs font-medium text-slate-600">Customer (Optional for Walk-in)</label>
                    <select name="customer_id" x-model="customer_id" class="w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">
                        <option value="">Walk-in Customer</option>
                        @foreach ($customers as $c)
                            <option value="{{ $c->id }}">{{ $c->name }}{{ $c->phone ? " ({$c->phone})" : '' }}</option>
                        @endforeach
                    </select>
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
                            <button type="button" @click="paid_amount = Number(grandTotal.toFixed(2)); paidTouched = true" class="font-medium text-brand-600 hover:underline">Exact</button>
                            <button type="button" @click="paid_amount = 0; paidTouched = true" class="text-slate-500 hover:underline">Credit (0)</button>
                        </div>
                    </div>
                    <input type="number" name="paid_amount" step="0.01" min="0" x-model.number="paid_amount" @input="paidTouched = true"
                           class="w-full rounded-lg border-slate-300 text-right text-base font-bold shadow-sm focus:border-brand-500 focus:ring-brand-500">
                </div>

                <dl class="space-y-1.5 border-t border-slate-200 pt-3">
                    <div class="flex justify-between text-slate-600"><dt>Subtotal</dt><dd x-text="fmt(subtotal)"></dd></div>
                    <div class="flex justify-between text-base font-bold text-slate-900"><dt>Grand Total</dt><dd x-text="fmt(grandTotal)"></dd></div>
                    <div class="flex justify-between font-semibold" :class="dueAmount > 0 ? 'text-rose-600' : 'text-emerald-700'">
                        <dt x-text="changeAmount > 0 ? 'Change' : 'Due Balance'"></dt>
                        <dd x-text="changeAmount > 0 ? fmt(changeAmount) : fmt(dueAmount)"></dd>
                    </div>
                </dl>

                <button type="submit" :disabled="cart.length === 0"
                        class="mt-2 w-full rounded-lg bg-brand-600 px-4 py-3 text-sm font-semibold text-white shadow hover:bg-brand-500 disabled:cursor-not-allowed disabled:opacity-40">
                    Complete Sale &amp; Generate Invoice
                </button>
            </div>
        </form>
    </div>
</x-app-layout>
