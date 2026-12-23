<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\PinLoginRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AuthenticatedSessionController extends Controller
{
    /**
     * Display the dual login view (Standard Email/Password + Quick PIN).
     */
    public function create(): View
    {
        $pinUsers = User::active()
            ->where('pin_enabled', true)
            ->whereNotNull('login_pin')
            ->orderBy('name')
            ->get(['id', 'name', 'email']);

        return view('auth.login', compact('pinUsers'));
    }

    /**
     * Handle an incoming standard email/password authentication request.
     */
    public function store(LoginRequest $request): RedirectResponse
    {
        $request->authenticate();

        $request->session()->regenerate();

        $user = $request->user();
        activity('auth')
            ->causedBy($user)
            ->event('login_password')
            ->withProperties([
                'ip_address' => $request->ip(),
                'user_agent' => substr((string) $request->userAgent(), 0, 255),
            ])
            ->log("{$user->name} signed in using Email & Password");

        return redirect()->intended(route('dashboard', absolute: false));
    }

    /**
     * Handle an incoming Quick PIN authentication request.
     */
    public function storePin(PinLoginRequest $request): RedirectResponse
    {
        $request->authenticate();

        $request->session()->regenerate();

        $user = $request->user();
        activity('auth')
            ->causedBy($user)
            ->event('login_pin')
            ->withProperties([
                'ip_address' => $request->ip(),
                'user_agent' => substr((string) $request->userAgent(), 0, 255),
            ])
            ->log("{$user->name} signed in using Quick PIN");

        return redirect()->intended(route('dashboard', absolute: false));
    }

    /**
     * Destroy an authenticated session.
     */
    public function destroy(Request $request): RedirectResponse
    {
        if ($user = $request->user()) {
            activity('auth')
                ->causedBy($user)
                ->event('logout')
                ->withProperties([
                    'ip_address' => $request->ip(),
                    'user_agent' => substr((string) $request->userAgent(), 0, 255),
                ])
                ->log("{$user->name} signed out");
        }

        Auth::guard('web')->logout();

        $request->session()->invalidate();

        $request->session()->regenerateToken();

        return redirect('/');
    }
}
