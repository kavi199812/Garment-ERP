<x-app-layout title="Edit Employee Role">
    <x-slot name="header">Edit Employee Role</x-slot>
    <x-slot name="subheader">{{ $employeeRole->name }} · {{ $activeEmployeeCount }} active employee(s)</x-slot>

    <x-slot name="actions">
        <a href="{{ route('employee-roles.index') }}" class="inline-flex items-center gap-1.5 rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">
            <x-icon name="arrow-left" class="h-4 w-4" />
            Back
        </a>
    </x-slot>

    <form method="POST" action="{{ route('employee-roles.update', $employeeRole) }}"
          x-data="{
              originalRate: {{ (float) $employeeRole->default_salary }},
              rate: {{ (float) old('default_salary', (float) $employeeRole->default_salary) }},
              get rateChanged() {
                  return Number(this.rate) !== Number(this.originalRate);
              }
          }"
          class="card max-w-xl p-6 space-y-5">
        @csrf
        @method('PUT')

        <div>
            <x-input-label for="name" :value="__('Role Name *')" />
            <x-text-input id="name" name="name" type="text" class="mt-1 block w-full" :value="old('name', $employeeRole->name)" required />
            <x-input-error :messages="$errors->get('name')" class="mt-1.5" />
        </div>

        <div>
            <x-input-label for="default_salary" :value="__('Default Daily Rate *')" />
            <input id="default_salary" name="default_salary" type="number" step="0.01" min="0" x-model.number="rate" required
                   class="mt-1 block w-full rounded-md border-slate-300 font-semibold shadow-sm focus:border-brand-500 focus:ring-brand-500 sm:text-sm">
            <x-input-error :messages="$errors->get('default_salary')" class="mt-1.5" />
        </div>

        {{-- Shown automatically when the rate is changed and there are active employees in this role --}}
        @if ($activeEmployeeCount > 0)
            <div x-show="rateChanged" x-cloak class="rounded-lg border border-amber-200 bg-amber-50 p-4 space-y-2.5">
                <p class="text-xs font-semibold uppercase tracking-wider text-amber-800">
                    Apply rate change to {{ $activeEmployeeCount }} existing active {{ $employeeRole->name }}(s)?
                </p>

                <label class="flex cursor-pointer items-start gap-2.5 text-sm text-slate-700">
                    <input type="radio" name="apply_to_employees" value="next_month" @checked(old('apply_to_employees', 'next_month') === 'next_month')
                           class="mt-0.5 border-slate-300 text-brand-600 focus:ring-brand-500">
                    <span>
                        <strong class="text-slate-900">Apply from Next Month</strong> ({{ today()->addMonthNoOverflow()->startOfMonth()->format('d M Y') }}) — Recommended
                        <span class="block text-xs text-slate-500">Current month payroll stays on the old rate; new rate starts next month.</span>
                    </span>
                </label>

                <label class="flex cursor-pointer items-start gap-2.5 text-sm text-slate-700">
                    <input type="radio" name="apply_to_employees" value="this_month" @checked(old('apply_to_employees') === 'this_month')
                           class="mt-0.5 border-slate-300 text-brand-600 focus:ring-brand-500">
                    <span>
                        <strong class="text-slate-900">Apply from This Month (Immediately)</strong>
                        <span class="block text-xs text-slate-500">Updates all active {{ $employeeRole->name }}s' daily rate right away for the current month.</span>
                    </span>
                </label>

                <label class="flex cursor-pointer items-start gap-2.5 text-sm text-slate-700">
                    <input type="radio" name="apply_to_employees" value="new_only" @checked(old('apply_to_employees') === 'new_only')
                           class="mt-0.5 border-slate-300 text-brand-600 focus:ring-brand-500">
                    <span>
                        <strong class="text-slate-900">New Employees Only</strong>
                        <span class="block text-xs text-slate-500">Keep existing employees' rates unchanged.</span>
                    </span>
                </label>
            </div>
        @endif

        <div>
            <x-input-label for="description" :value="__('Description')" />
            <textarea id="description" name="description" rows="2" class="mt-1 block w-full rounded-md border-slate-300 shadow-sm focus:border-brand-500 focus:ring-brand-500 sm:text-sm">{{ old('description', $employeeRole->description) }}</textarea>
        </div>

        <label class="inline-flex items-center gap-2">
            <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $employeeRole->is_active)) class="rounded border-slate-300 text-brand-600 focus:ring-brand-500">
            <span class="text-sm text-slate-700">Active role</span>
        </label>

        <div class="flex items-center justify-end gap-3 border-t border-slate-100 pt-5">
            <a href="{{ route('employee-roles.index') }}" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">Cancel</a>
            <x-primary-button>Update Role</x-primary-button>
        </div>
    </form>
</x-app-layout>
