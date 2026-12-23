@php
    $initialItems = old('items', [['raw_material_id' => '', 'quantity' => 1, 'purpose' => '']]);
@endphp

<x-app-layout title="Record Material Usage">
    <x-slot name="header">Record Manual Material Usage</x-slot>
    <x-slot name="subheader">Deduct raw materials consumed on the floor. Quantities are validated live against current stock.</x-slot>

    <x-slot name="actions">
        <a href="{{ route('material-usages.index') }}" class="inline-flex items-center gap-1.5 rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">
            <x-icon name="arrow-left" class="h-4 w-4" />
            Usage History
        </a>
    </x-slot>

    <form method="POST" action="{{ route('material-usages.store') }}"
          x-data="{
              materials: @js($rawMaterials),
              items: @js($initialItems).map(r => ({
                  raw_material_id: r.raw_material_id ? String(r.raw_material_id) : '',
                  quantity: Number(r.quantity) || 0,
                  purpose: r.purpose || '',
              })),
              addRow() {
                  this.items.push({ raw_material_id: '', quantity: 1, purpose: '' });
              },
              removeRow(idx) {
                  if (this.items.length > 1) this.items.splice(idx, 1);
              },
              findMaterial(id) {
                  return this.materials.find(m => String(m.id) === String(id)) || null;
              },
              totalUsedFor(materialId) {
                  if (!materialId) return 0;
                  return this.items
                      .filter(r => String(r.raw_material_id) === String(materialId))
                      .reduce((sum, r) => sum + (Number(r.quantity) || 0), 0);
              },
              exceedsStock(row) {
                  const mat = this.findMaterial(row.raw_material_id);
                  if (!mat) return false;
                  return this.totalUsedFor(row.raw_material_id) > Number(mat.current_stock);
              },
              get hasError() {
                  return this.items.some(r => this.exceedsStock(r));
              }
          }"
          class="space-y-6">
        @csrf

        <div class="card p-6">
            <div class="grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-3">
                <div>
                    <x-input-label for="usage_date" :value="__('Usage Date *')" />
                    <x-text-input id="usage_date" name="usage_date" type="date" class="mt-1 block w-full"
                                  :value="old('usage_date', today()->toDateString())" required />
                    <x-input-error :messages="$errors->get('usage_date')" class="mt-1.5" />
                </div>

                <div>
                    <x-input-label for="issued_to" :value="__('Issued To (Optional)')" />
                    <select id="issued_to" name="issued_to" class="mt-1 block w-full rounded-md border-slate-300 shadow-sm focus:border-brand-500 focus:ring-brand-500 sm:text-sm">
                        <option value="">— Cutting / Sewing Floor —</option>
                        @foreach ($employees as $emp)
                            <option value="{{ $emp->id }}" @selected(old('issued_to') == $emp->id)>{{ $emp->name }} ({{ $emp->employee_code }})</option>
                        @endforeach
                    </select>
                </div>
            </div>
        </div>

        <div class="card overflow-hidden">
            <div class="flex items-center justify-between border-b border-slate-100 px-6 py-4">
                <div>
                    <h2 class="text-sm font-semibold uppercase tracking-wider text-slate-500">Raw Materials Consumed</h2>
                    <p class="text-xs text-slate-400">Available stock and unit are displayed next to each quantity field.</p>
                </div>
                <button type="button" @click="addRow()"
                        class="inline-flex items-center gap-1.5 rounded-lg bg-slate-900 px-3 py-1.5 text-xs font-medium text-white hover:bg-slate-800">
                    <x-icon name="plus" class="h-3.5 w-3.5" />
                    Add Material
                </button>
            </div>

            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50 text-left text-xs font-medium uppercase tracking-wider text-slate-500">
                        <tr>
                            <th class="px-5 py-3">Raw Material *</th>
                            <th class="w-44 px-4 py-3 text-right">Available Stock</th>
                            <th class="w-44 px-4 py-3 text-right">Qty Used *</th>
                            <th class="px-4 py-3">Purpose / Notes</th>
                            <th class="w-14 px-3 py-3"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 bg-white">
                        <template x-for="(row, index) in items" :key="index">
                            <tr :class="exceedsStock(row) && 'bg-rose-50/60'">
                                <td class="px-5 py-3">
                                    <select :name="`items[${index}][raw_material_id]`" x-model="row.raw_material_id" required
                                            class="block w-full rounded-md border-slate-300 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">
                                        <option value="">Select raw material...</option>
                                        <template x-for="m in materials" :key="m.id">
                                            <option :value="String(m.id)" x-text="`${m.name} (${m.sku})`"></option>
                                        </template>
                                    </select>
                                </td>
                                <td class="whitespace-nowrap px-4 py-3 text-right">
                                    <template x-if="findMaterial(row.raw_material_id)">
                                        <span class="inline-flex items-center gap-1 rounded-full px-2.5 py-0.5 text-xs font-semibold"
                                              :class="findMaterial(row.raw_material_id).current_stock > 0 ? 'bg-slate-100 text-slate-700' : 'bg-rose-100 text-rose-700'">
                                            <span x-text="findMaterial(row.raw_material_id).current_stock"></span>
                                            <span x-text="findMaterial(row.raw_material_id).unit"></span>
                                        </span>
                                    </template>
                                    <template x-if="!findMaterial(row.raw_material_id)">
                                        <span class="text-xs text-slate-400">—</span>
                                    </template>
                                </td>
                                <td class="px-4 py-3">
                                    <div class="relative">
                                        <input type="number" step="0.001" min="0.001" required
                                               :max="findMaterial(row.raw_material_id)?.current_stock ?? null"
                                               :name="`items[${index}][quantity]`" x-model.number="row.quantity"
                                               :class="exceedsStock(row) ? 'border-rose-500 focus:border-rose-500 focus:ring-rose-500' : 'border-slate-300 focus:border-brand-500 focus:ring-brand-500'"
                                               class="block w-full rounded-md pr-14 text-right text-sm font-semibold shadow-sm">
                                        <span class="pointer-events-none absolute right-2.5 top-1/2 -translate-y-1/2 text-xs text-slate-400"
                                              x-text="findMaterial(row.raw_material_id)?.unit || ''"></span>
                                    </div>
                                    <p x-show="exceedsStock(row)" x-cloak class="mt-1 text-right text-xs font-medium text-rose-600">
                                        Exceeds available stock!
                                    </p>
                                </td>
                                <td class="px-4 py-3">
                                    <input type="text" :name="`items[${index}][purpose]`" x-model="row.purpose" placeholder="e.g. Cutting floor, Line 2, Sample..."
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
                <a href="{{ route('material-usages.index') }}" class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">Cancel</a>
                <x-primary-button x-bind:disabled="hasError" class="disabled:cursor-not-allowed disabled:opacity-50">Record Material Usage</x-primary-button>
            </div>
        </div>
    </form>
</x-app-layout>
