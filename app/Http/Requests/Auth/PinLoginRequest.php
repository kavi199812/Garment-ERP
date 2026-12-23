<?php

namespace App\Http\Requests\Auth;

use App\Models\User;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class PinLoginRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'identifier' => ['required', 'string', 'max:255'],
            'pin' => ['required', 'digits_between:4,6'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'identifier.required' => 'Please select your account or enter your email.',
            'pin.digits_between' => 'Enter a valid 4 to 6 digit numeric PIN.',
        ];
    }

    /**
     * Authenticate using a hashed 4-6 digit numeric PIN with strict rate limiting (5/min).
     *
     * @throws ValidationException
     */
    public function authenticate(): void
    {
        $this->ensureIsNotRateLimited();

        $identifier = trim((string) $this->input('identifier'));

        $user = ctype_digit($identifier)
            ? User::find((int) $identifier)
            : User::where('email', Str::lower($identifier))->first();

        $valid = $user !== null
            && $user->is_active
            && $user->pin_enabled
            && ! empty($user->login_pin)
            && Hash::check((string) $this->input('pin'), $user->login_pin);

        if (! $valid) {
            RateLimiter::hit($this->throttleKey(), 60);

            $reason = match (true) {
                $user === null => 'user_not_found',
                ! $user->is_active => 'user_inactive',
                ! $user->pin_enabled || empty($user->login_pin) => 'pin_disabled',
                default => 'invalid_pin',
            };

            activity('auth')
                ->event('login_failed')
                ->withProperties([
                    'method' => 'pin',
                    'identifier' => $identifier,
                    'reason' => $reason,
                    'ip_address' => $this->ip(),
                    'user_agent' => substr((string) $this->userAgent(), 0, 255),
                ])
                ->log("Failed PIN login attempt for {$identifier} ({$reason})");

            throw ValidationException::withMessages([
                'pin' => __('Invalid PIN or PIN login is not enabled for this account.'),
            ]);
        }

        RateLimiter::clear($this->throttleKey());

        Auth::login($user, $this->boolean('remember'));
        $user->forceFill(['last_login_at' => now()])->saveQuietly();
    }

    /** @throws ValidationException */
    public function ensureIsNotRateLimited(): void
    {
        if (! RateLimiter::tooManyAttempts($this->throttleKey(), 5)) {
            return;
        }

        event(new Lockout($this));

        $seconds = RateLimiter::availableIn($this->throttleKey());

        throw ValidationException::withMessages([
            'pin' => trans('auth.throttle', [
                'seconds' => $seconds,
                'minutes' => ceil($seconds / 60),
            ]),
        ]);
    }

    public function throttleKey(): string
    {
        return 'pin-login:'.Str::transliterate(Str::lower(trim((string) $this->input('identifier'))).'|'.$this->ip());
    }
}
