@php($material = $rawMaterial ?? null)

<div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
    <div>
        <x-input-label for="name" :value="__('Material Name *')" />
        <x-text-input id="name" name="name" type="text" class="mt-1 block w-full" :value="old('name', $material?->name)" required autofocus />
        <x-input-error :messages="$errors->get('name')" class="mt-1.5" />
    </div>

    <div>
        <x-input-label for="sku" :value="__('SKU *')" />
        <x-text-input id="sku" name="sku" type="text" class="mt-1 block w-full uppercase" :value="old('sku', $material?->sku)" placeholder="e.g. RM-FAB-001" required />
        <x-input-error :messages="$errors->get('sku')" class="mt-1.5" />
    </div>

    <div>
        <x-input-label for="category" :value="__('Category')" />
        <x-text-input id="category" name="category" type="text" class="mt-1 block w-full" :value="old('category', $material?->category)" placeholder="Fabric, Thread, Buttons, Zippers..." />
        <x-input-error :messages="$errors->get('category')" class="mt-1.5" />
    </div>

    <div>
        <x-input-label for="color" :value="__('Color / Shade')" />
        <x-text-input id="color" name="color" type="text" class="mt-1 block w-full" :value="old('color', $material?->color)" />
        <x-input-error :messages="$errors->get('color')" class="mt-1.5" />
    </div>

    <div>
        <x-input-label for="unit" :value="__('Unit of Measure *')" />
        <select id="unit" name="unit" required class="mt-1 block w-full rounded-md border-slate-300 shadow-sm focus:border-brand-500 focus:ring-brand-500 sm:text-sm">
            @foreach ($units as $value => $label)
                <option value="{{ $value }}" @selected(old('unit', $material?->unit?->value ?? 'meter') === $value)>{{ $label }}</option>
            @endforeach
        </select>
        <x-input-error :messages="$errors->get('unit')" class="mt-1.5" />
    </div>

    <div>
        <x-input-label for="reorder_level" :value="__('Reorder Level *')" />
        <x-text-input id="reorder_level" name="reorder_level" type="number" step="0.001" min="0" class="mt-1 block w-full" :value="old('reorder_level', $material ? (float) $material->reorder_level : 0)" required />
        <x-input-error :messages="$errors->get('reorder_level')" class="mt-1.5" />
    </div>

    @if (! $material)
        <div>
            <x-input-label for="current_stock" :value="__('Opening Stock')" />
            <x-text-input id="current_stock" name="current_stock" type="number" step="0.001" min="0" class="mt-1 block w-full" :value="old('current_stock', 0)" />
            <p class="mt-1 text-xs text-slate-400">Logged automatically as an opening movement in the stock ledger.</p>
            <x-input-error :messages="$errors->get('current_stock')" class="mt-1.5" />
        </div>

        <div>
            <x-input-label for="opening_unit_cost" :value="__('Opening Unit Cost')" />
            <x-text-input id="opening_unit_cost" name="opening_unit_cost" type="number" step="0.0001" min="0" class="mt-1 block w-full" :value="old('opening_unit_cost', 0)" />
            <x-input-error :messages="$errors->get('opening_unit_cost')" class="mt-1.5" />
        </div>
    @else
        <div class="sm:col-span-2 rounded-lg border border-slate-200 bg-slate-50 px-4 py-3 text-sm text-slate-600">
            Current Stock: <span class="font-semibold text-slate-900">{{ (float) $material->current_stock }} {{ $material->unit->value }}</span>
            <span class="mx-2 text-slate-300">|</span>
            Avg. Cost: <span class="font-semibold text-slate-900">{{ number_format((float) $material->average_cost, 2) }}</span>
            <p class="mt-1 text-xs text-slate-400">Stock balances are updated automatically via Purchases, Material Usage, and Stock Adjustments to maintain ledger integrity.</p>
        </div>
    @endif

    <div class="sm:col-span-2">
        <x-input-label for="description" :value="__('Description')" />
        <textarea id="description" name="description" rows="2" class="mt-1 block w-full rounded-md border-slate-300 shadow-sm focus:border-brand-500 focus:ring-brand-500 sm:text-sm">{{ old('description', $material?->description) }}</textarea>
        <x-input-error :messages="$errors->get('description')" class="mt-1.5" />
    </div>

    <div class="sm:col-span-2">
        <label class="inline-flex items-center gap-2">
            <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $material?->is_active ?? true))
                   class="rounded border-slate-300 text-brand-600 shadow-sm focus:ring-brand-500">
            <span class="text-sm text-slate-700">Active material</span>
        </label>
    </div>
</div>
