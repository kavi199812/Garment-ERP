@php
    $role = $role ?? null;
    $selected = old('permissions', $assigned ?? []);
    $allPerms = collect($modules)->flatMap(fn ($perms) => array_keys($perms))->values()->all();
@endphp

<div x-data="{
    selected: @js(array_values($selected)),
    allPerms: @js($allPerms),
    toggleAll() {
        this.selected = this.selected.length === this.allPerms.length ? [] : [...this.allPerms];
    },
    moduleSelected(perms) {
        return perms.every(p => this.selected.includes(p));
    },
    toggleModule(perms) {
        if (this.moduleSelected(perms)) {
            this.selected = this.selected.filter(p => !perms.includes(p));
        } else {
            const set = new Set([...this.selected, ...perms]);
            this.selected = Array.from(set);
        }
    }
}" class="space-y-6">

    <div class="card flex flex-col gap-4 p-6 sm:flex-row sm:items-end sm:justify-between">
        <div class="max-w-md flex-1">
            <x-input-label for="name" :value="__('Role Name *')" />
            <x-text-input id="name" name="name" type="text" class="mt-1 block w-full" :value="old('name', $role?->name)" placeholder="e.g. Cashier, Storekeeper, HR Clerk" required autofocus />
            <x-input-error :messages="$errors->get('name')" class="mt-1.5" />
        </div>

        <div class="flex items-center gap-3">
            <span class="rounded-full bg-brand-50 px-3 py-1 text-xs font-semibold text-brand-700"
                  x-text="`${selected.length} / ${allPerms.length} permissions selected`"></span>
            <button type="button" @click="toggleAll()"
                    class="rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50"
                    x-text="selected.length === allPerms.length ? 'Deselect All' : 'Select All'"></button>
        </div>
    </div>

    {{-- Module Checkbox Matrix --}}
    <div class="grid grid-cols-1 gap-5 md:grid-cols-2">
        @foreach ($modules as $moduleName => $perms)
            @php($permKeys = array_keys($perms))
            <div class="card overflow-hidden">
                <div class="flex items-center justify-between border-b border-slate-100 bg-slate-50 px-5 py-3">
                    <h3 class="text-sm font-semibold text-slate-900">{{ $moduleName }}</h3>
                    <button type="button" @click="toggleModule(@js($permKeys))"
                            class="text-xs font-medium text-brand-600 hover:text-brand-500"
                            x-text="moduleSelected(@js($permKeys)) ? 'Clear module' : 'Select all'"></button>
                </div>
                <div class="divide-y divide-slate-100 p-4">
                    @foreach ($perms as $permKey => $permLabel)
                        <label class="flex cursor-pointer items-start gap-3 py-2 text-sm hover:text-slate-900">
                            <input type="checkbox" name="permissions[]" value="{{ $permKey }}" x-model="selected"
                                   class="mt-0.5 rounded border-slate-300 text-brand-600 shadow-sm focus:ring-brand-500">
                            <span>
                                <span class="block font-medium text-slate-800">{{ $permLabel }}</span>
                                <span class="block font-mono text-[11px] text-slate-400">{{ $permKey }}</span>
                            </span>
                        </label>
                    @endforeach
                </div>
            </div>
        @endforeach
    </div>
</div>
