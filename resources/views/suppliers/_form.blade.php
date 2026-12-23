@php($supplier = $supplier ?? null)

<div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
    <div>
        <x-input-label for="name" :value="__('Supplier Name *')" />
        <x-text-input id="name" name="name" type="text" class="mt-1 block w-full" :value="old('name', $supplier?->name)" required autofocus />
        <x-input-error :messages="$errors->get('name')" class="mt-1.5" />
    </div>

    <div>
        <x-input-label for="company_name" :value="__('Company Name')" />
        <x-text-input id="company_name" name="company_name" type="text" class="mt-1 block w-full" :value="old('company_name', $supplier?->company_name)" />
        <x-input-error :messages="$errors->get('company_name')" class="mt-1.5" />
    </div>

    <div>
        <x-input-label for="contact_person" :value="__('Contact Person')" />
        <x-text-input id="contact_person" name="contact_person" type="text" class="mt-1 block w-full" :value="old('contact_person', $supplier?->contact_person)" />
        <x-input-error :messages="$errors->get('contact_person')" class="mt-1.5" />
    </div>

    <div>
        <x-input-label for="phone" :value="__('Phone')" />
        <x-text-input id="phone" name="phone" type="text" class="mt-1 block w-full" :value="old('phone', $supplier?->phone)" />
        <x-input-error :messages="$errors->get('phone')" class="mt-1.5" />
    </div>

    <div>
        <x-input-label for="email" :value="__('Email')" />
        <x-text-input id="email" name="email" type="email" class="mt-1 block w-full" :value="old('email', $supplier?->email)" />
        <x-input-error :messages="$errors->get('email')" class="mt-1.5" />
    </div>

    <div>
        <x-input-label for="opening_balance" :value="__('Opening Balance (Due)')" />
        <x-text-input id="opening_balance" name="opening_balance" type="number" step="0.01" min="0" class="mt-1 block w-full" :value="old('opening_balance', $supplier?->opening_balance ?? '0.00')" />
        <x-input-error :messages="$errors->get('opening_balance')" class="mt-1.5" />
    </div>

    <div class="sm:col-span-2">
        <x-input-label for="address" :value="__('Address')" />
        <textarea id="address" name="address" rows="2" class="mt-1 block w-full rounded-md border-slate-300 shadow-sm focus:border-brand-500 focus:ring-brand-500 sm:text-sm">{{ old('address', $supplier?->address) }}</textarea>
        <x-input-error :messages="$errors->get('address')" class="mt-1.5" />
    </div>

    <div class="sm:col-span-2">
        <x-input-label for="notes" :value="__('Notes')" />
        <textarea id="notes" name="notes" rows="2" class="mt-1 block w-full rounded-md border-slate-300 shadow-sm focus:border-brand-500 focus:ring-brand-500 sm:text-sm">{{ old('notes', $supplier?->notes) }}</textarea>
        <x-input-error :messages="$errors->get('notes')" class="mt-1.5" />
    </div>

    <div class="sm:col-span-2">
        <label class="inline-flex items-center gap-2">
            <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $supplier?->is_active ?? true))
                   class="rounded border-slate-300 text-brand-600 shadow-sm focus:ring-brand-500">
            <span class="text-sm text-slate-700">Active supplier</span>
        </label>
    </div>
</div>
