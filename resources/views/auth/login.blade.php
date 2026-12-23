@php
    $pinUsers = $pinUsers ?? collect();
    $initialTab = ($errors->has('pin') || $errors->has('identifier') || old('login_mode') === 'pin') ? 'pin' : 'password';
@endphp

<x-guest-layout>
    <h1 class="text-2xl font-semibold tracking-tight text-slate-900">Sign in</h1>
    <p class="mt-1 text-sm text-slate-500">Choose standard email login or quick factory PIN login.</p>

    <x-auth-session-status class="mt-5" :status="session('status')" />

    <div x-data="{
        tab: '{{ $initialTab }}',
        pin: '',
        appendDigit(d) {
            if (this.pin.length < 6) this.pin += String(d);
        },
        backspace() {
            this.pin = this.pin.slice(0, -1);
        },
        clearPin() {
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
            <button type="button" @click="tab = 'pin'"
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

        {{-- Tab 2: Quick PIN Login --}}
        <form x-show="tab === 'pin'" x-cloak method="POST" action="{{ route('login.pin') }}" class="mt-6 space-y-4">
            @csrf
            <input type="hidden" name="login_mode" value="pin">

            <div>
                <x-input-label for="identifier" :value="__('Select User')" />
                @if ($pinUsers->isNotEmpty())
                    <select id="identifier" name="identifier" required
                            class="mt-1 block w-full rounded-md border-slate-300 shadow-sm focus:border-brand-500 focus:ring-brand-500 sm:text-sm">
                        <option value="">Choose your name...</option>
                        @foreach ($pinUsers as $pu)
                            <option value="{{ $pu->id }}" @selected(old('identifier') == $pu->id)>{{ $pu->name }}</option>
                        @endforeach
                    </select>
                @else
                    <x-text-input id="identifier" name="identifier" type="text" class="mt-1 block w-full" :value="old('identifier')" placeholder="Enter your email or user ID" required />
                @endif
                <x-input-error :messages="$errors->get('identifier')" class="mt-1.5" />
            </div>

            <div>
                <x-input-label for="pin" :value="__('4–6 Digit PIN')" />
                <input id="pin" name="pin" type="password" inputmode="numeric" maxlength="6" x-model="pin" required autocomplete="off"
                       placeholder="••••"
                       class="mt-1 block w-full rounded-md border-slate-300 text-center font-mono text-2xl tracking-[0.5em] shadow-sm focus:border-brand-500 focus:ring-brand-500">
                <x-input-error :messages="$errors->get('pin')" class="mt-1.5" />
            </div>

            {{-- Touch-friendly Numeric Keypad --}}
            <div class="grid grid-cols-3 gap-2 pt-1">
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

            <x-primary-button class="w-full justify-center py-2.5">
                {{ __('Sign in with PIN') }}
            </x-primary-button>
        </form>
    </div>
</x-guest-layout>
