<x-app-layout :title="'Edit Production '.$production->batch_no">
    <x-slot name="header">Edit Production Batch {{ $production->batch_no }}</x-slot>
    <x-slot name="subheader">{{ $production->finishedProduct->name }} ({{ $production->finishedProduct->sku }})</x-slot>

    <x-slot name="actions">
        <a href="{{ route('productions.index') }}" class="inline-flex items-center gap-1.5 rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">
            <x-icon name="arrow-left" class="h-4 w-4" />
            Back
        </a>
    </x-slot>

    <form method="POST" action="{{ route('productions.update', $production) }}" class="card max-w-2xl p-6">
        @csrf
        @method('PUT')

        <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
            <div>
                <x-input-label for="production_date" :value="__('Production Date *')" />
                <x-text-input id="production_date" name="production_date" type="date" class="mt-1 block w-full"
                              :value="old('production_date', $production->production_date->toDateString())" required />
                <x-input-error :messages="$errors->get('production_date')" class="mt-1.5" />
            </div>

            <div>
                <x-input-label for="supervisor_id" :value="__('Supervisor')" />
                <select id="supervisor_id" name="supervisor_id" class="mt-1 block w-full rounded-md border-slate-300 shadow-sm focus:border-brand-500 focus:ring-brand-500 sm:text-sm">
                    <option value="">— None —</option>
                    @foreach ($supervisors as $sup)
                        <option value="{{ $sup->id }}" @selected(old('supervisor_id', $production->supervisor_id) == $sup->id)>{{ $sup->name }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <x-input-label for="quantity" :value="__('Quantity Produced *')" />
                <x-text-input id="quantity" name="quantity" type="number" step="0.001" min="0.001" class="mt-1 block w-full"
                              :value="old('quantity', (float) $production->quantity)" required />
                <p class="mt-1 text-xs text-slate-400">Changing quantity records a delta adjustment in the stock ledger.</p>
                <x-input-error :messages="$errors->get('quantity')" class="mt-1.5" />
            </div>

            <div>
                <x-input-label for="rejected_quantity" :value="__('Rejected Quantity')" />
                <x-text-input id="rejected_quantity" name="rejected_quantity" type="number" step="0.001" min="0" class="mt-1 block w-full"
                              :value="old('rejected_quantity', (float) $production->rejected_quantity)" />
                <x-input-error :messages="$errors->get('rejected_quantity')" class="mt-1.5" />
            </div>

            <div class="sm:col-span-2">
                <x-input-label for="notes" :value="__('Notes')" />
                <textarea id="notes" name="notes" rows="2" class="mt-1 block w-full rounded-md border-slate-300 shadow-sm focus:border-brand-500 focus:ring-brand-500 sm:text-sm">{{ old('notes', $production->notes) }}</textarea>
            </div>
        </div>

        <div class="mt-6 flex items-center justify-end gap-3 border-t border-slate-100 pt-5">
            <a href="{{ route('productions.index') }}" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">Cancel</a>
            <x-primary-button>Update Batch</x-primary-button>
        </div>
    </form>
</x-app-layout>
