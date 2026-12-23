@php
    $u = $user ?? null;
    $currentRole = old('role', $u?->roles?->first()?->name ?? '');
@endphp

<div x-data="{ pinEnabled: {{ old('pin_enabled', $u?->pin_enabled ?? false) ? 'true' : 'false' }} }" class="space-y-6">
    <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
        <div>
            <x-input-label for="name" :value="__('Full Name *')" />
            <x-text-input id="name" name="name" type="text" class="mt-1 block w-full" :value="old('name', $u?->name)" required autofocus />
            <x-input-error :messages="$errors->get('name')" class="mt-1.5" />
        </div>

        <div>
            <x-input-label for="email" :value="__('Email Address *')" />
            <x-text-input id="email" name="email" type="email" class="mt-1 block w-full" :value="old('email', $u?->email)" required />
            <x-input-error :messages="$errors->get('email')" class="mt-1.5" />
        </div>

        <div>
            <x-input-label for="phone" :value="__('Phone')" />
            <x-text-input id="phone" name="phone" type="text" class="mt-1 block w-full" :value="old('phone', $u?->phone)" />
            <x-input-error :messages="$errors->get('phone')" class="mt-1.5" />
        </div>

        <div>
            <x-input-label for="role" :value="__('Assigned Role *')" />
            <select id="role" name="role" required class="mt-1 block w-full rounded-md border-slate-300 shadow-sm focus:border-brand-500 focus:ring-brand-500 sm:text-sm">
                <option value="">Select role...</option>
                @foreach ($roles as $roleName)
                    <option value="{{ $roleName }}" @selected($currentRole === $roleName)>{{ $roleName }}</option>
                @endforeach
            </select>
            <x-input-error :messages="$errors->get('role')" class="mt-1.5" />
        </div>

        <div>
            <x-input-label for="password" :value="$u ? __('New Password (leave blank to keep)') : __('Password *')" />
            <x-text-input id="password" name="password" type="password" class="mt-1 block w-full" :required="! $u" autocomplete="new-password" />
            <x-input-error :messages="$errors->get('password')" class="mt-1.5" />
        </div>

        <div>
            <x-input-label for="password_confirmation" :value="__('Confirm Password')" />
            <x-text-input id="password_confirmation" name="password_confirmation" type="password" class="mt-1 block w-full" :required="! $u" autocomplete="new-password" />
        </div>
    </div>

    {{-- Account Status & Quick PIN Login --}}
    <div class="rounded-xl border border-slate-200 bg-slate-50 p-5 space-y-4">
        <div class="flex flex-wrap items-center gap-6">
            <label class="inline-flex cursor-pointer items-center gap-2">
                <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $u?->is_active ?? true))
                       class="rounded border-slate-300 text-brand-600 focus:ring-brand-500">
                <span class="text-sm font-medium text-slate-700">Account Active</span>
            </label>

            <label class="inline-flex cursor-pointer items-center gap-2">
                <input type="checkbox" name="pin_enabled" value="1" x-model="pinEnabled"
                       class="rounded border-slate-300 text-brand-600 focus:ring-brand-500">
                <span class="text-sm font-medium text-slate-700">Enable Quick PIN Login</span>
            </label>
        </div>

        <div x-show="pinEnabled" x-collapse x-cloak class="max-w-xs pt-1">
            <x-input-label for="login_pin" :value="$u && $u->login_pin ? __('Reset Login PIN (4 digits, blank = keep current)') : __('Login PIN (4 digits) *')" />
            <input id="login_pin" name="login_pin" type="password" inputmode="numeric" pattern="[0-9]{4}" maxlength="4"
                   placeholder="••••" autocomplete="off"
                   class="mt-1 block w-full rounded-md border-slate-300 font-mono text-base tracking-[0.5em] shadow-sm focus:border-brand-500 focus:ring-brand-500">
            <p class="mt-1 text-xs text-slate-500">Must be a unique 4-digit PIN. Stored securely using one-way hashing.</p>
            <x-input-error :messages="$errors->get('login_pin')" class="mt-1.5" />
        </div>
    </div>
</div>
