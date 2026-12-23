<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreUserRequest;
use App\Http\Requests\UpdateUserRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;
use Spatie\Permission\Models\Role;

class UserController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->string('search'));

        $users = User::query()
            ->with('roles:id,name')
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%");
                });
            })
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        return view('users.index', compact('users', 'search'));
    }

    public function create(Request $request): View
    {
        $roles = Role::query()
            ->when(! $request->user()->isSuperAdmin(), fn ($q) => $q->where('name', '!=', User::ROLE_SUPER_ADMIN))
            ->orderBy('name')
            ->pluck('name');

        return view('users.create', compact('roles'));
    }

    public function store(StoreUserRequest $request): RedirectResponse
    {
        $data = $request->validated();

        if ($data['role'] === User::ROLE_SUPER_ADMIN && ! $request->user()->isSuperAdmin()) {
            abort(403, 'Only a Super Admin can assign the Super Admin role.');
        }

        if (! empty($data['login_pin']) && $this->pinAlreadyInUse($data['login_pin'])) {
            return back()->withInput()->withErrors(['login_pin' => 'This 4-digit PIN is already assigned to another user. Please choose a unique PIN.']);
        }

        DB::transaction(function () use ($data) {
            $user = User::create([
                'name' => $data['name'],
                'email' => $data['email'],
                'phone' => $data['phone'] ?? null,
                'password' => $data['password'],
                'is_active' => $data['is_active'],
                'pin_enabled' => $data['pin_enabled'],
            ]);

            $forced = ['email_verified_at' => now()];
            if (! empty($data['login_pin'])) {
                $forced['login_pin'] = Hash::make($data['login_pin']);
            }
            $user->forceFill($forced)->save();

            $user->syncRoles([$data['role']]);
        });

        return redirect()
            ->route('users.index')
            ->with('success', "User \"{$data['name']}\" created successfully.");
    }

    public function edit(Request $request, User $user): View
    {
        if ($user->isSuperAdmin() && ! $request->user()->isSuperAdmin()) {
            abort(403, 'Only a Super Admin can edit another Super Admin account.');
        }

        $roles = Role::query()
            ->when(! $request->user()->isSuperAdmin(), fn ($q) => $q->where('name', '!=', User::ROLE_SUPER_ADMIN))
            ->orderBy('name')
            ->pluck('name');

        return view('users.edit', compact('user', 'roles'));
    }

    public function update(UpdateUserRequest $request, User $user): RedirectResponse
    {
        $actor = $request->user();
        $data = $request->validated();

        if ($user->isSuperAdmin() && ! $actor->isSuperAdmin()) {
            abort(403, 'Only a Super Admin can edit another Super Admin account.');
        }

        if ($data['role'] === User::ROLE_SUPER_ADMIN && ! $actor->isSuperAdmin()) {
            abort(403, 'Only a Super Admin can assign the Super Admin role.');
        }

        if (! empty($data['login_pin']) && $this->pinAlreadyInUse($data['login_pin'], $user->id)) {
            return back()->withInput()->withErrors(['login_pin' => 'This 4-digit PIN is already assigned to another user. Please choose a unique PIN.']);
        }

        // Prevent demoting or deactivating the last active Super Admin.
        if ($user->isSuperAdmin() && ($data['role'] !== User::ROLE_SUPER_ADMIN || ! $data['is_active'])) {
            $otherSuperAdmins = User::active()
                ->role(User::ROLE_SUPER_ADMIN)
                ->where('id', '!=', $user->id)
                ->count();

            if ($otherSuperAdmins === 0) {
                return back()->with('error', 'Cannot demote or deactivate the last remaining active Super Admin.');
            }
        }

        DB::transaction(function () use ($user, $data) {
            $updates = [
                'name' => $data['name'],
                'email' => $data['email'],
                'phone' => $data['phone'] ?? null,
                'is_active' => $data['is_active'],
                'pin_enabled' => $data['pin_enabled'],
            ];

            if (! empty($data['password'])) {
                $updates['password'] = $data['password'];
            }

            $user->update($updates);

            if (! empty($data['login_pin'])) {
                $user->forceFill(['login_pin' => Hash::make($data['login_pin'])])->save();
            }

            $oldRole = $user->roles()->pluck('name')->first();
            $user->syncRoles([$data['role']]);

            if ($oldRole !== $data['role'] || ! empty($data['login_pin'])) {
                activity('users')
                    ->performedOn($user)
                    ->event('security_updated')
                    ->withProperties([
                        'old' => ['role' => $oldRole],
                        'attributes' => ['role' => $data['role'], 'pin_reset' => ! empty($data['login_pin'])],
                        'ip_address' => request()?->ip(),
                    ])
                    ->log("Updated security settings for {$user->name} (Role: {$data['role']})");
            }
        });

        return redirect()
            ->route('users.index')
            ->with('success', "User \"{$user->name}\" updated.");
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        $actor = $request->user();

        if ($actor->is($user)) {
            return back()->with('error', 'You cannot delete your own account.');
        }

        if ($user->isSuperAdmin() && ! $actor->isSuperAdmin()) {
            abort(403, 'Only a Super Admin can delete another Super Admin account.');
        }

        if ($user->isSuperAdmin()) {
            $otherSuperAdmins = User::role(User::ROLE_SUPER_ADMIN)->where('id', '!=', $user->id)->count();
            if ($otherSuperAdmins === 0) {
                return back()->with('error', 'Cannot delete the last remaining Super Admin.');
            }
        }

        $name = $user->name;
        $user->delete();

        return redirect()
            ->route('users.index')
            ->with('success', "User \"{$name}\" deleted.");
    }

    private function pinAlreadyInUse(string $plainPin, ?int $ignoreUserId = null): bool
    {
        return User::query()
            ->whereNotNull('login_pin')
            ->when($ignoreUserId, fn ($q) => $q->where('id', '!=', $ignoreUserId))
            ->get(['id', 'login_pin'])
            ->contains(fn (User $other) => Hash::check($plainPin, $other->login_pin));
    }
}
