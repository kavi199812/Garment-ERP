<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProfileUpdateRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Redirect;
use Illuminate\View\View;

class ProfileController extends Controller
{
    /**
     * Display the user's profile form.
     */
    public function edit(Request $request): View
    {
        return view('profile.edit', [
            'user' => $request->user(),
        ]);
    }

    /**
     * Update the user's profile information.
     */
    public function update(ProfileUpdateRequest $request): RedirectResponse
    {
        $request->user()->fill($request->validated());

        if ($request->user()->isDirty('email')) {
            $request->user()->email_verified_at = null;
        }

        $request->user()->save();

        return Redirect::route('profile.edit')->with('status', 'profile-updated');
    }

    /**
     * Enable, update, or disable the user's Quick PIN login.
     */
    public function updatePin(Request $request): RedirectResponse
    {
        $user = $request->user();
        $pinEnabled = $request->boolean('pin_enabled');
        $needsPin = $pinEnabled && empty($user->login_pin);

        $validated = $request->validateWithBag('updatePin', [
            'current_password' => ['required', 'current_password'],
            'login_pin' => [$needsPin ? 'required' : 'nullable', 'digits:4', 'confirmed'],
        ], [
            'login_pin.required' => 'Enter a 4-digit numeric PIN to enable Quick PIN login.',
            'login_pin.digits' => 'PIN must be exactly 4 numeric digits.',
        ]);

        if (! empty($validated['login_pin'])) {
            $duplicate = \App\Models\User::query()
                ->where('id', '!=', $user->id)
                ->whereNotNull('login_pin')
                ->get(['id', 'login_pin'])
                ->contains(fn ($other) => Hash::check($validated['login_pin'], $other->login_pin));

            if ($duplicate) {
                return Redirect::route('profile.edit')->withErrors(
                    ['login_pin' => 'This 4-digit PIN is already in use by another user. Please choose a different PIN.'],
                    'updatePin'
                );
            }
        }

        $user->pin_enabled = $pinEnabled;
        if (! empty($validated['login_pin'])) {
            $user->forceFill(['login_pin' => Hash::make($validated['login_pin'])]);
        }
        $user->save();

        activity('users')
            ->performedOn($user)
            ->event('security_updated')
            ->withProperties([
                'attributes' => [
                    'pin_enabled' => $pinEnabled,
                    'pin_changed' => ! empty($validated['login_pin']),
                ],
                'ip_address' => $request->ip(),
            ])
            ->log("{$user->name} updated their Quick PIN login settings");

        return Redirect::route('profile.edit')->with('success', $pinEnabled ? 'Quick PIN login updated.' : 'Quick PIN login disabled.');
    }

    // Self-service account deletion is intentionally disabled: user accounts are managed by Admins
    // and must be deactivated (is_active = false), never deleted, to preserve audit trails.
}
