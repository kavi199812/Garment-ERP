@php
    $initialTab = ($errors->has('pin') || old('login_mode') === 'pin') ? 'pin' : 'password';
@endphp

<x-guest-layout>
    <h1 class="text-2xl font-semibold tracking-tight text-slate-900">Sign in</h1>
    <p class="mt-1 text-sm text-slate-500">Choose standard email login or quick 4-digit PIN login.</p>

    <x-auth-session-status class="mt-5" :status="session('status')" />

    <div x-data="{
        tab: '{{ $initialTab }}',
        pin: '',
        showKeypad: false,
        submitting: false,
        init() {
            if (this.tab === 'pin') {
                this.$nextTick(() => this.$refs.pinInput?.focus());
            }
        },
        onPinChange() {
            this.pin = this.pin.replace(/\D/g, '').slice(0, 4);
            if (this.pin.length === 4 && !this.submitting) {
                this.submitting = true;
                this.$nextTick(() => this.$refs.pinForm.submit());
            }
        },
        appendDigit(d) {
            if (this.submitting || this.pin.length >= 4) return;
            this.pin += String(d);
            this.onPinChange();
        },
        backspace() {
            if (this.submitting) return;
            this.pin = this.pin.slice(0, -1);
        },
        clearPin() {
            if (this.submitting) return;
            this.pin = '';
        }
    }" class="mt-6">

        {{-- Tab Switcher --}}
        <div class="grid grid-cols-2 rounded-lg bg-slate-200/70 p-1 text-sm font-medium">
            <button type="button" @click="tab = 'password'"
                    :class="tab === 'password' ? 'bg-white text-slate-900 shadow-sm' : 'text-slate-600 hover:text-slate-900'"
                    class="rounded-md py-2 transition">
                Email &amp; Password
            </button>
            <button type="button" @click="tab = 'pin'; $nextTick(() => $refs.pinInput?.focus())"
                    :class="tab === 'pin' ? 'bg-white text-slate-900 shadow-sm' : 'text-slate-600 hover:text-slate-900'"
                    class="rounded-md py-2 transition">
                Quick PIN Login
            </button>
        </div>

        {{-- Tab 1: Standard Login --}}
        <form x-show="tab === 'password'" method="POST" action="{{ route('login') }}" class="mt-6 space-y-5">
            @csrf

            <div>
                <x-input-label for="email" :value="__('Email')" />
                <x-text-input id="email" class="mt-1 block w-full" type="email" name="email" :value="old('email')" required autofocus autocomplete="username" />
                <x-input-error :messages="$errors->get('email')" class="mt-2" />
            </div>

            <div>
                <div class="flex items-center justify-between">
                    <x-input-label for="password" :value="__('Password')" />
                    @if (Route::has('password.request'))
                        <a class="text-xs font-medium text-brand-600 hover:text-brand-500" href="{{ route('password.request') }}">
                            {{ __('Forgot password?') }}
                        </a>
                    @endif
                </div>
                <x-text-input id="password" class="mt-1 block w-full" type="password" name="password" required autocomplete="current-password" />
                <x-input-error :messages="$errors->get('password')" class="mt-2" />
            </div>

            <label for="remember_me" class="flex items-center gap-2">
                <input id="remember_me" type="checkbox" class="rounded border-slate-300 text-brand-600 shadow-sm focus:ring-brand-500" name="remember">
                <span class="text-sm text-slate-600">{{ __('Remember me') }}</span>
            </label>

            <x-primary-button class="w-full justify-center py-2.5">
                {{ __('Sign in') }}
            </x-primary-button>
        </form>

        {{-- Tab 2: Quick 4-Digit PIN Login (PIN-only, auto-submits on 4th digit) --}}
        <form x-ref="pinForm" x-show="tab === 'pin'" x-cloak method="POST" action="{{ route('login.pin') }}" class="mt-6 space-y-4">
            @csrf
            <input type="hidden" name="login_mode" value="pin">

            <div>
                <div class="flex items-center justify-between">
                    <x-input-label for="pin" :value="__('4-Digit PIN')" />
                    <button type="button" @click="showKeypad = !showKeypad"
                            class="text-xs font-medium text-brand-600 hover:text-brand-500"
                            x-text="showKeypad ? 'Hide Number Pad' : 'Use Number Pad'"></button>
                </div>
                <input x-ref="pinInput" id="pin" name="pin" type="password" inputmode="numeric" pattern="[0-9]{4}" maxlength="4"
                       x-model="pin" @input="onPinChange()" :readonly="submitting" required autocomplete="off" placeholder="••••"
                       class="mt-1.5 block w-full rounded-md border-slate-300 py-2.5 text-center font-mono text-2xl tracking-[0.6em] shadow-sm focus:border-brand-500 focus:ring-brand-500">
                <p x-show="submitting" x-cloak class="mt-2 text-center text-xs font-medium text-brand-600">Signing in...</p>
                <p x-show="!submitting" class="mt-2 text-center text-xs text-slate-400">Enters automatically after 4 digits.</p>
                <x-input-error :messages="$errors->get('pin')" class="mt-1.5 text-center" />
            </div>

            {{-- Optional Touch Numeric Keypad (shown only when toggled) --}}
            <div x-show="showKeypad" x-collapse x-cloak class="grid grid-cols-3 gap-2 pt-1">
                @foreach ([1, 2, 3, 4, 5, 6, 7, 8, 9] as $digit)
                    <button type="button" @click="appendDigit({{ $digit }})"
                            class="rounded-lg border border-slate-200 bg-white py-3 text-lg font-semibold text-slate-800 shadow-sm hover:bg-slate-50 active:bg-slate-100">
                        {{ $digit }}
                    </button>
                @endforeach
                <button type="button" @click="clearPin()" class="rounded-lg border border-slate-200 bg-slate-100 py-3 text-xs font-semibold uppercase text-slate-600 hover:bg-slate-200">Clear</button>
                <button type="button" @click="appendDigit(0)" class="rounded-lg border border-slate-200 bg-white py-3 text-lg font-semibold text-slate-800 shadow-sm hover:bg-slate-50 active:bg-slate-100">0</button>
                <button type="button" @click="backspace()" class="rounded-lg border border-slate-200 bg-slate-100 py-3 text-sm font-semibold text-slate-600 hover:bg-slate-200">&larr;</button>
            </div>
        </form>
    </div>
</x-guest-layout>
