<?php

namespace App\Http\Requests\Auth;

use App\Models\User;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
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
            'pin' => ['required', 'digits:4'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'pin.required' => 'Please enter your 4-digit PIN.',
            'pin.digits' => 'PIN must be exactly 4 numeric digits.',
        ];
    }

    /**
     * Identify and authenticate an active PIN-enabled user by their unique 4-digit PIN.
     * Strictly rate limited (max 5 failed attempts per minute per IP).
     *
     * @throws ValidationException
     */
    public function authenticate(): void
    {
        $this->ensureIsNotRateLimited();

        $pin = (string) $this->input('pin');

        $matchedUser = null;
        $candidates = User::active()
            ->where('pin_enabled', true)
            ->whereNotNull('login_pin')
            ->get();

        foreach ($candidates as $candidate) {
            if (Hash::check($pin, $candidate->login_pin)) {
                $matchedUser = $candidate;
                break;
            }
        }

        if (! $matchedUser) {
            RateLimiter::hit($this->throttleKey(), 60);

            activity('auth')
                ->event('login_failed')
                ->withProperties([
                    'method' => 'pin',
                    'reason' => 'invalid_or_disabled_pin',
                    'ip_address' => $this->ip(),
                    'user_agent' => substr((string) $this->userAgent(), 0, 255),
                ])
                ->log('Failed 4-digit PIN login attempt');

            throw ValidationException::withMessages([
                'pin' => __('Invalid 4-digit PIN or PIN login is disabled.'),
            ]);
        }

        RateLimiter::clear($this->throttleKey());

        Auth::login($matchedUser, $this->boolean('remember'));
        $matchedUser->forceFill(['last_login_at' => now()])->saveQuietly();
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
        return 'pin-login:'.$this->ip();
    }
}
