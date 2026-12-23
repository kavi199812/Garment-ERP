<x-app-layout title="Add Employee Role">
    <x-slot name="header">Add Employee Role</x-slot>
    <x-slot name="subheader">Define a factory job designation and its default daily wage rate.</x-slot>

    <x-slot name="actions">
        <a href="{{ route('employee-roles.index') }}" class="inline-flex items-center gap-1.5 rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">
            <x-icon name="arrow-left" class="h-4 w-4" />
            Back
        </a>
    </x-slot>

    <form method="POST" action="{{ route('employee-roles.store') }}" class="card max-w-xl p-6 space-y-5">
        @csrf

        <div>
            <x-input-label for="name" :value="__('Role Name *')" />
            <x-text-input id="name" name="name" type="text" class="mt-1 block w-full" :value="old('name')" placeholder="e.g. Overlock Operator" required autofocus />
            <x-input-error :messages="$errors->get('name')" class="mt-1.5" />
        </div>

        <div>
            <x-input-label for="default_salary" :value="__('Default Daily Rate *')" />
            <x-text-input id="default_salary" name="default_salary" type="number" step="0.01" min="0" class="mt-1 block w-full" :value="old('default_salary', 1000)" required />
            <p class="mt-1 text-xs text-slate-400">Auto-fills when creating an employee with this role (can be overridden per employee).</p>
            <x-input-error :messages="$errors->get('default_salary')" class="mt-1.5" />
        </div>

        <div>
            <x-input-label for="description" :value="__('Description')" />
            <textarea id="description" name="description" rows="2" class="mt-1 block w-full rounded-md border-slate-300 shadow-sm focus:border-brand-500 focus:ring-brand-500 sm:text-sm">{{ old('description') }}</textarea>
            <x-input-error :messages="$errors->get('description')" class="mt-1.5" />
        </div>

        <label class="inline-flex items-center gap-2">
            <input type="checkbox" name="is_active" value="1" @checked(old('is_active', true)) class="rounded border-slate-300 text-brand-600 focus:ring-brand-500">
            <span class="text-sm text-slate-700">Active role</span>
        </label>

        <div class="flex items-center justify-end gap-3 border-t border-slate-100 pt-5">
            <a href="{{ route('employee-roles.index') }}" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">Cancel</a>
            <x-primary-button>Save Role</x-primary-button>
        </div>
    </form>
</x-app-layout>
