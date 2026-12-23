@php($product = $finishedProduct ?? null)

<div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
    <div>
        <x-input-label for="name" :value="__('Product Name *')" />
        <x-text-input id="name" name="name" type="text" class="mt-1 block w-full" :value="old('name', $product?->name)" placeholder="e.g. Men's Polo Shirt" required autofocus />
        <x-input-error :messages="$errors->get('name')" class="mt-1.5" />
    </div>

    <div>
        <x-input-label for="sku" :value="__('SKU *')" />
        <x-text-input id="sku" name="sku" type="text" class="mt-1 block w-full uppercase" :value="old('sku', $product?->sku)" placeholder="e.g. FG-POLO-L-NVY" required />
        <x-input-error :messages="$errors->get('sku')" class="mt-1.5" />
    </div>

    <div>
        <x-input-label for="size" :value="__('Size')" />
        <x-text-input id="size" name="size" type="text" class="mt-1 block w-full" :value="old('size', $product?->size)" placeholder="S, M, L, XL, 32..." />
        <x-input-error :messages="$errors->get('size')" class="mt-1.5" />
    </div>

    <div>
        <x-input-label for="color" :value="__('Color')" />
        <x-text-input id="color" name="color" type="text" class="mt-1 block w-full" :value="old('color', $product?->color)" placeholder="Navy Blue, Black, White..." />
        <x-input-error :messages="$errors->get('color')" class="mt-1.5" />
    </div>

    <div>
        <x-input-label for="category" :value="__('Category')" />
        <x-text-input id="category" name="category" type="text" class="mt-1 block w-full" :value="old('category', $product?->category)" placeholder="Shirts, Trousers, Uniforms..." />
        <x-input-error :messages="$errors->get('category')" class="mt-1.5" />
    </div>

    <div>
        <x-input-label for="barcode" :value="__('Barcode (Optional)')" />
        <x-text-input id="barcode" name="barcode" type="text" class="mt-1 block w-full" :value="old('barcode', $product?->barcode)" />
        <x-input-error :messages="$errors->get('barcode')" class="mt-1.5" />
    </div>

    <div>
        <x-input-label for="unit" :value="__('Unit *')" />
        <select id="unit" name="unit" required class="mt-1 block w-full rounded-md border-slate-300 shadow-sm focus:border-brand-500 focus:ring-brand-500 sm:text-sm">
            @foreach ($units as $value => $label)
                <option value="{{ $value }}" @selected(old('unit', $product?->unit?->value ?? 'piece') === $value)>{{ $label }}</option>
            @endforeach
        </select>
        <x-input-error :messages="$errors->get('unit')" class="mt-1.5" />
    </div>

    <div>
        <x-input-label for="reorder_level" :value="__('Low Stock Alert Level *')" />
        <x-text-input id="reorder_level" name="reorder_level" type="number" step="0.001" min="0" class="mt-1 block w-full" :value="old('reorder_level', $product ? (float) $product->reorder_level : 10)" required />
        <x-input-error :messages="$errors->get('reorder_level')" class="mt-1.5" />
    </div>

    <div>
        <x-input-label for="selling_price" :value="__('Selling Price *')" />
        <x-text-input id="selling_price" name="selling_price" type="number" step="0.01" min="0" class="mt-1 block w-full" :value="old('selling_price', $product ? (float) $product->selling_price : 0)" required />
        <x-input-error :messages="$errors->get('selling_price')" class="mt-1.5" />
    </div>

    <div>
        <x-input-label for="cost_price" :value="__('Estimated Cost Price')" />
        <x-text-input id="cost_price" name="cost_price" type="number" step="0.01" min="0" class="mt-1 block w-full" :value="old('cost_price', $product ? (float) $product->cost_price : 0)" />
        <x-input-error :messages="$errors->get('cost_price')" class="mt-1.5" />
    </div>

    @if (! $product)
        <div class="sm:col-span-2">
            <x-input-label for="current_stock" :value="__('Opening Stock')" />
            <x-text-input id="current_stock" name="current_stock" type="number" step="0.001" min="0" class="mt-1 block w-full sm:max-w-xs" :value="old('current_stock', 0)" />
            <p class="mt-1 text-xs text-slate-400">If greater than 0, an opening entry is logged automatically in stock movements.</p>
            <x-input-error :messages="$errors->get('current_stock')" class="mt-1.5" />
        </div>
    @else
        <div class="sm:col-span-2 rounded-lg border border-slate-200 bg-slate-50 px-4 py-3 text-sm text-slate-600">
            Current Stock: <span class="font-semibold text-slate-900">{{ number_format((float) $product->current_stock, 2) }} {{ $product->unit->value }}</span>
            <p class="mt-1 text-xs text-slate-400">Stock balances are updated via Daily Production and POS Sales to maintain ledger integrity.</p>
        </div>
    @endif

    <div class="sm:col-span-2">
        <x-input-label for="description" :value="__('Description')" />
        <textarea id="description" name="description" rows="2" class="mt-1 block w-full rounded-md border-slate-300 shadow-sm focus:border-brand-500 focus:ring-brand-500 sm:text-sm">{{ old('description', $product?->description) }}</textarea>
        <x-input-error :messages="$errors->get('description')" class="mt-1.5" />
    </div>

    <div class="sm:col-span-2">
        <label class="inline-flex items-center gap-2">
            <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $product?->is_active ?? true))
                   class="rounded border-slate-300 text-brand-600 shadow-sm focus:ring-brand-500">
            <span class="text-sm text-slate-700">Active product</span>
        </label>
    </div>
</div>
