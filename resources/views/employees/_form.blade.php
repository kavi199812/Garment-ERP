@php
    $emp = $employee ?? null;
    $roleRates = $roles->mapWithKeys(fn ($r) => [$r->id => (float) $r->default_salary]);
@endphp

<div x-data="{
    rates: @js($roleRates),
    roleId: '{{ old('employee_role_id', $emp?->employee_role_id ?? '') }}',
    originalRate: {{ $emp ? (float) $emp->basic_salary : 0 }},
    dailyRate: '{{ old('basic_salary', $emp ? (float) ($emp->next_basic_salary ?? $emp->basic_salary) : '') }}',
    isEditing: {{ $emp ? 'true' : 'false' }},
    onRoleChange() {
        if (this.roleId && this.rates[this.roleId] !== undefined) {
            this.dailyRate = this.rates[this.roleId];
        }
    },
    get rateChanged() {
        return this.isEditing && Number(this.dailyRate) !== Number(this.originalRate);
    }
}" class="grid grid-cols-1 gap-5 sm:grid-cols-2">
    <div>
        <x-input-label for="name" :value="__('Full Name *')" />
        <x-text-input id="name" name="name" type="text" class="mt-1 block w-full" :value="old('name', $emp?->name)" required autofocus />
        <x-input-error :messages="$errors->get('name')" class="mt-1.5" />
    </div>

    <div>
        <x-input-label for="biometric_id" :value="__('Biometric / Fingerprint ID *')" />
        <x-text-input id="biometric_id" name="biometric_id" type="text" class="mt-1 block w-full font-mono" :value="old('biometric_id', $emp?->biometric_id)" placeholder="e.g. 1001" required />
        <p class="mt-1 text-xs text-slate-400">Must match the enroll/user ID on the fingerprint machine.</p>
        <x-input-error :messages="$errors->get('biometric_id')" class="mt-1.5" />
    </div>

    <div>
        <x-input-label for="employee_role_id" :value="__('Role / Designation *')" />
        <select id="employee_role_id" name="employee_role_id" x-model="roleId" @change="onRoleChange()" required
                class="mt-1 block w-full rounded-md border-slate-300 shadow-sm focus:border-brand-500 focus:ring-brand-500 sm:text-sm">
            <option value="">Select a role...</option>
            @foreach ($roles as $role)
                <option value="{{ $role->id }}">
                    {{ $role->name }} (Default: {{ number_format((float) $role->default_salary, 2) }}/day)
                </option>
            @endforeach
        </select>
        <x-input-error :messages="$errors->get('employee_role_id')" class="mt-1.5" />
    </div>

    <div>
        <x-input-label for="basic_salary" :value="__('Daily Wage Rate *')" />
        <input id="basic_salary" name="basic_salary" type="number" step="0.01" min="0" x-model="dailyRate" required
               class="mt-1 block w-full rounded-md border-slate-300 font-semibold shadow-sm focus:border-brand-500 focus:ring-brand-500 sm:text-sm">
        <p class="mt-1 text-xs text-slate-400">Auto-filled from selected role; you can override for this employee.</p>
        @if ($emp && $emp->hasScheduledRateChange())
            <p class="mt-1 text-xs font-medium text-amber-700">
                Current month rate: {{ number_format((float) $emp->basic_salary, 2) }} · Scheduled: {{ number_format((float) $emp->next_basic_salary, 2) }} from {{ $emp->next_salary_effective_from->format('d M Y') }}.
            </p>
        @endif
        <x-input-error :messages="$errors->get('basic_salary')" class="mt-1.5" />
    </div>

    @if ($emp)
        <div x-show="rateChanged" x-cloak class="rounded-lg border border-amber-200 bg-amber-50 p-4 sm:col-span-2">
            <p class="text-xs font-semibold uppercase tracking-wider text-amber-800">When should the new daily rate apply?</p>
            <div class="mt-2.5 flex flex-col gap-2 sm:flex-row sm:gap-6 text-sm text-slate-700">
                <label class="inline-flex cursor-pointer items-center gap-2">
                    <input type="radio" name="rate_apply_mode" value="next_month" @checked(old('rate_apply_mode', 'next_month') === 'next_month')
                           class="border-slate-300 text-brand-600 focus:ring-brand-500">
                    <span><strong>Apply from Next Month</strong> ({{ today()->addMonthNoOverflow()->startOfMonth()->format('d M Y') }}) — Recommended</span>
                </label>
                <label class="inline-flex cursor-pointer items-center gap-2">
                    <input type="radio" name="rate_apply_mode" value="immediate" @checked(old('rate_apply_mode') === 'immediate')
                           class="border-slate-300 text-brand-600 focus:ring-brand-500">
                    <span>Apply Immediately (Current Month)</span>
                </label>
            </div>
        </div>
    @endif

    <div>
        <x-input-label for="employee_code" :value="__('Employee Code')" />
        <x-text-input id="employee_code" name="employee_code" type="text" class="mt-1 block w-full font-mono uppercase"
                      :value="old('employee_code', $emp?->employee_code ?? ($nextCode ?? ''))" />
        <x-input-error :messages="$errors->get('employee_code')" class="mt-1.5" />
    </div>

    <div>
        <x-input-label for="phone" :value="__('Phone')" />
        <x-text-input id="phone" name="phone" type="text" class="mt-1 block w-full" :value="old('phone', $emp?->phone)" />
        <x-input-error :messages="$errors->get('phone')" class="mt-1.5" />
    </div>

    <div>
        <x-input-label for="national_id" :value="__('NIC / National ID')" />
        <x-text-input id="national_id" name="national_id" type="text" class="mt-1 block w-full" :value="old('national_id', $emp?->national_id)" />
        <x-input-error :messages="$errors->get('national_id')" class="mt-1.5" />
    </div>

    <div>
        <x-input-label for="joining_date" :value="__('Join Date *')" />
        <x-text-input id="joining_date" name="joining_date" type="date" class="mt-1 block w-full"
                      :value="old('joining_date', $emp?->joining_date?->toDateString() ?? today()->toDateString())" required />
        <x-input-error :messages="$errors->get('joining_date')" class="mt-1.5" />
    </div>

    <div>
        <x-input-label for="status" :value="__('Status *')" />
        <select id="status" name="status" required class="mt-1 block w-full rounded-md border-slate-300 shadow-sm focus:border-brand-500 focus:ring-brand-500 sm:text-sm">
            @foreach ($statuses as $val => $label)
                <option value="{{ $val }}" @selected(old('status', $emp?->status?->value ?? 'active') === $val)>{{ $label }}</option>
            @endforeach
        </select>
        <x-input-error :messages="$errors->get('status')" class="mt-1.5" />
    </div>

    <div class="sm:col-span-2">
        <x-input-label for="address" :value="__('Address')" />
        <textarea id="address" name="address" rows="2" class="mt-1 block w-full rounded-md border-slate-300 shadow-sm focus:border-brand-500 focus:ring-brand-500 sm:text-sm">{{ old('address', $emp?->address) }}</textarea>
    </div>

    <div class="sm:col-span-2">
        <x-input-label for="notes" :value="__('Notes')" />
        <textarea id="notes" name="notes" rows="2" class="mt-1 block w-full rounded-md border-slate-300 shadow-sm focus:border-brand-500 focus:ring-brand-500 sm:text-sm">{{ old('notes', $emp?->notes) }}</textarea>
    </div>
</div>
