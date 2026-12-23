<x-app-layout title="Add Manual Expense">
    <x-slot name="header">Add Manual Expense</x-slot>
    <x-slot name="subheader">Record electricity, water, rent, transport, or maintenance costs.</x-slot>
    <x-slot name="actions">
        <a href="{{ route('expenses.index') }}" class="inline-flex items-center gap-1.5 rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">
            <x-icon name="arrow-left" class="h-4 w-4" /> Back
        </a>
    </x-slot>

    <form method="POST" action="{{ route('expenses.store') }}" class="card max-w-2xl p-6 space-y-5">
        @csrf
        <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
            <div>
                <x-input-label for="expense_category_id" :value="__('Category *')" />
                <select id="expense_category_id" name="expense_category_id" required class="mt-1 block w-full rounded-md border-slate-300 shadow-sm sm:text-sm">
                    <option value="">Select category...</option>
                    @foreach ($categories as $cat)
                        <option value="{{ $cat->id }}" @selected(old('expense_category_id') == $cat->id)>{{ $cat->name }}</option>
                    @endforeach
                </select>
                <x-input-error :messages="$errors->get('expense_category_id')" class="mt-1" />
            </div>

            <div>
                <x-input-label for="expense_date" :value="__('Date *')" />
                <x-text-input id="expense_date" name="expense_date" type="date" class="mt-1 block w-full" :value="old('expense_date', today()->toDateString())" required />
            </div>

            <div class="sm:col-span-2">
                <x-input-label for="title" :value="__('Title / Description *')" />
                <x-text-input id="title" name="title" type="text" class="mt-1 block w-full" :value="old('title')" placeholder="e.g. December Factory Electricity Bill" required />
            </div>

            <div>
                <x-input-label for="amount" :value="__('Amount *')" />
                <x-text-input id="amount" name="amount" type="number" step="0.01" min="0.01" class="mt-1 block w-full text-right font-semibold" :value="old('amount')" required />
            </div>

            <div>
                <x-input-label for="payment_method" :value="__('Payment Method *')" />
                <select id="payment_method" name="payment_method" required class="mt-1 block w-full rounded-md border-slate-300 shadow-sm sm:text-sm">
                    @foreach ($paymentMethods as $val => $label)
                        <option value="{{ $val }}" @selected(old('payment_method', 'cash') === $val)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>

            <div class="sm:col-span-2">
                <x-input-label for="description" :value="__('Additional Notes')" />
                <textarea id="description" name="description" rows="2" class="mt-1 block w-full rounded-md border-slate-300 shadow-sm sm:text-sm">{{ old('description') }}</textarea>
            </div>
        </div>

        <div class="flex items-center justify-end gap-3 border-t border-slate-100 pt-5">
            <a href="{{ route('expenses.index') }}" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">Cancel</a>
            <x-primary-button>Save Expense</x-primary-button>
        </div>
    </form>
</x-app-layout>
