<section x-data="{ pinEnabled: {{ old('pin_enabled', $user->pin_enabled) ? 'true' : 'false' }} }">
    <header>
        <h2 class="text-lg font-medium text-slate-900">
            {{ __('Quick PIN Login') }}
        </h2>
        <p class="mt-1 text-sm text-slate-600">
            {{ __('Set a unique 4-digit numeric PIN for fast sign-in on factory terminals. Stored securely as a one-way hash.') }}
        </p>
    </header>

    <form method="POST" action="{{ route('profile.pin.update') }}" class="mt-6 space-y-5">
        @csrf
        @method('PUT')

        <label class="inline-flex cursor-pointer items-center gap-2.5">
            <input type="checkbox" name="pin_enabled" value="1" x-model="pinEnabled"
                   class="rounded border-slate-300 text-brand-600 shadow-sm focus:ring-brand-500">
            <span class="text-sm font-medium text-slate-700">Enable Quick PIN Login</span>
            @if ($user->pin_enabled && ! empty($user->login_pin))
                <span class="rounded-full bg-emerald-50 px-2 py-0.5 text-xs font-medium text-emerald-700">Active</span>
            @endif
        </label>

        <div x-show="pinEnabled" x-collapse class="grid grid-cols-1 gap-4 sm:grid-cols-2">
            <div>
                <x-input-label for="login_pin" :value="$user->login_pin ? __('New 4-Digit PIN (blank = keep current)') : __('New 4-Digit PIN *')" />
                <input id="login_pin" name="login_pin" type="password" inputmode="numeric" pattern="[0-9]{4}" maxlength="4" placeholder="••••" autocomplete="off"
                       class="mt-1 block w-full rounded-md border-slate-300 font-mono text-base tracking-[0.5em] shadow-sm focus:border-brand-500 focus:ring-brand-500">
                <x-input-error :messages="$errors->updatePin->get('login_pin')" class="mt-1.5" />
            </div>

            <div>
                <x-input-label for="login_pin_confirmation" :value="__('Confirm 4-Digit PIN')" />
                <input id="login_pin_confirmation" name="login_pin_confirmation" type="password" inputmode="numeric" pattern="[0-9]{4}" maxlength="4" placeholder="••••" autocomplete="off"
                       class="mt-1 block w-full rounded-md border-slate-300 font-mono text-base tracking-[0.5em] shadow-sm focus:border-brand-500 focus:ring-brand-500">
            </div>
        </div>

        <div class="max-w-sm">
            <x-input-label for="pin_current_password" :value="__('Current Password (Required to Confirm) *')" />
            <x-text-input id="pin_current_password" name="current_password" type="password" class="mt-1 block w-full" required autocomplete="current-password" />
            <x-input-error :messages="$errors->updatePin->get('current_password')" class="mt-1.5" />
        </div>

        <div class="flex items-center gap-4">
            <x-primary-button>{{ __('Save PIN Settings') }}</x-primary-button>
        </div>
    </form>
</section>
