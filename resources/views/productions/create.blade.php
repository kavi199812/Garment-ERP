@php
    $initialItems = old('items', [['finished_product_id' => '', 'quantity' => 1, 'rejected_quantity' => 0, 'notes' => '']]);
@endphp

<x-app-layout title="Log Daily Production">
    <x-slot name="header">Log Daily Production</x-slot>
    <x-slot name="subheader">Add multiple garment types/sizes produced for a date in a single entry.</x-slot>

    <x-slot name="actions">
        <a href="{{ route('productions.index') }}" class="inline-flex items-center gap-1.5 rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">
            <x-icon name="arrow-left" class="h-4 w-4" />
            Production History
        </a>
    </x-slot>

    <form method="POST" action="{{ route('productions.store') }}"
          x-data="{
              products: @js($products),
              items: @js($initialItems).map(r => ({
                  finished_product_id: r.finished_product_id ? String(r.finished_product_id) : '',
                  quantity: Number(r.quantity) || 1,
                  rejected_quantity: Number(r.rejected_quantity) || 0,
                  notes: r.notes || '',
              })),
              addRow() {
                  this.items.push({ finished_product_id: '', quantity: 1, rejected_quantity: 0, notes: '' });
              },
              removeRow(idx) {
                  if (this.items.length > 1) this.items.splice(idx, 1);
              },
              findProduct(id) {
                  return this.products.find(p => String(p.id) === String(id)) || null;
              },
              get totalProduced() {
                  return this.items.reduce((s, r) => s + (Number(r.quantity) || 0), 0);
              },
              get totalRejected() {
                  return this.items.reduce((s, r) => s + (Number(r.rejected_quantity) || 0), 0);
              }
          }"
          class="space-y-6">
        @csrf

        <div class="card p-6">
            <div class="grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-3">
                <div>
                    <x-input-label for="production_date" :value="__('Production Date *')" />
                    <x-text-input id="production_date" name="production_date" type="date" class="mt-1 block w-full"
                                  :value="old('production_date', today()->toDateString())" required />
                    <x-input-error :messages="$errors->get('production_date')" class="mt-1.5" />
                </div>

                <div>
                    <x-input-label for="supervisor_id" :value="__('Line Supervisor (Optional)')" />
                    <select id="supervisor_id" name="supervisor_id" class="mt-1 block w-full rounded-md border-slate-300 shadow-sm focus:border-brand-500 focus:ring-brand-500 sm:text-sm">
                        <option value="">— None —</option>
                        @foreach ($supervisors as $sup)
                            <option value="{{ $sup->id }}" @selected(old('supervisor_id') == $sup->id)>{{ $sup->name }} ({{ $sup->employee_code }})</option>
                        @endforeach
                    </select>
                </div>

                <div class="flex items-end">
                    <div class="w-full rounded-lg bg-emerald-50 px-4 py-2.5 text-sm text-emerald-800">
                        Total Good Output: <strong x-text="totalProduced.toFixed(2)"></strong>
                        <span class="mx-2 text-emerald-300">|</span>
                        Rejected: <strong x-text="totalRejected.toFixed(2)"></strong>
                    </div>
                </div>
            </div>
        </div>

        <div class="card overflow-hidden">
            <div class="flex items-center justify-between border-b border-slate-100 px-6 py-4">
                <div>
                    <h2 class="text-sm font-semibold uppercase tracking-wider text-slate-500">Finished Goods Produced</h2>
                    <p class="text-xs text-slate-400">Stock will be added to each selected finished product automatically.</p>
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
                            <th class="px-5 py-3">Finished Product *</th>
                            <th class="w-40 px-4 py-3 text-right">Qty Produced *</th>
                            <th class="w-32 px-4 py-3 text-right">Rejected</th>
                            <th class="px-4 py-3">Notes</th>
                            <th class="w-14 px-3 py-3"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 bg-white">
                        <template x-for="(row, index) in items" :key="index">
                            <tr>
                                <td class="px-5 py-3">
                                    <select :name="`items[${index}][finished_product_id]`" x-model="row.finished_product_id" required
                                            class="block w-full rounded-md border-slate-300 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">
                                        <option value="">Select finished product...</option>
                                        <template x-for="p in products" :key="p.id">
                                            <option :value="String(p.id)" x-text="`${p.label} (Stock: ${p.current_stock} ${p.unit})`"></option>
                                        </template>
                                    </select>
                                </td>
                                <td class="px-4 py-3">
                                    <div class="relative">
                                        <input type="number" step="0.001" min="0.001" required
                                               :name="`items[${index}][quantity]`" x-model.number="row.quantity"
                                               class="block w-full rounded-md border-slate-300 pr-14 text-right text-sm font-semibold shadow-sm focus:border-brand-500 focus:ring-brand-500">
                                        <span class="pointer-events-none absolute right-2.5 top-1/2 -translate-y-1/2 text-xs text-slate-400"
                                              x-text="findProduct(row.finished_product_id)?.unit || ''"></span>
                                    </div>
                                </td>
                                <td class="px-4 py-3">
                                    <input type="number" step="0.001" min="0"
                                           :name="`items[${index}][rejected_quantity]`" x-model.number="row.rejected_quantity"
                                           class="block w-full rounded-md border-slate-300 text-right text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">
                                </td>
                                <td class="px-4 py-3">
                                    <input type="text" :name="`items[${index}][notes]`" x-model="row.notes" placeholder="Optional line/shift note"
                                           class="block w-full rounded-md border-slate-300 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">
                                </td>
                                <td class="px-3 py-3 text-center">
                                    <button type="button" @click="removeRow(index)" :disabled="items.length === 1"
                                            class="rounded-md p-1.5 text-slate-400 hover:bg-rose-50 hover:text-rose-600 disabled:cursor-not-allowed disabled:opacity-30">
                                        <x-icon name="trash" class="h-4 w-4" />
                                    </button>
                                </td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>

            <div class="flex items-center justify-end gap-3 border-t border-slate-100 bg-slate-50 px-6 py-4">
                <a href="{{ route('productions.index') }}" class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">Cancel</a>
                <x-primary-button>Save Production Entries</x-primary-button>
            </div>
        </div>
    </form>
</x-app-layout>
