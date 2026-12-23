<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreRoleRequest;
use App\Http\Requests\UpdateRoleRequest;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RoleController extends Controller
{
    public function index(): View
    {
        $roles = Role::query()
            ->withCount(['permissions', 'users'])
            ->orderByRaw('CASE WHEN name = ? THEN 0 ELSE 1 END', [User::ROLE_SUPER_ADMIN])
            ->orderBy('name')
            ->get();

        return view('roles.index', compact('roles'));
    }

    public function create(): View
    {
        $modules = PermissionSeeder::MODULES;

        return view('roles.create', compact('modules'));
    }

    public function store(StoreRoleRequest $request): RedirectResponse
    {
        $data = $request->validated();

        DB::transaction(function () use ($data) {
            $role = Role::create(['name' => $data['name'], 'guard_name' => 'web']);
            $perms = $data['permissions'] ?? [];
            $role->syncPermissions($perms);

            activity('users')
                ->performedOn($role)
                ->event('created')
                ->withProperties([
                    'attributes' => ['name' => $role->name, 'permissions_count' => count($perms), 'permissions' => $perms],
                    'ip_address' => request()?->ip(),
                ])
                ->log("Created role \"{$role->name}\" with ".count($perms).' permission(s)');
        });

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        return redirect()
            ->route('roles.index')
            ->with('success', "Role \"{$data['name']}\" created.");
    }

    public function edit(Role $role): View|RedirectResponse
    {
        if ($role->name === User::ROLE_SUPER_ADMIN) {
            return redirect()
                ->route('roles.index')
                ->with('info', 'Super Admin automatically has all permissions and cannot be modified.');
        }

        $modules = PermissionSeeder::MODULES;
        $assigned = $role->permissions()->pluck('name')->all();

        return view('roles.edit', compact('role', 'modules', 'assigned'));
    }

    public function update(UpdateRoleRequest $request, Role $role): RedirectResponse
    {
        if ($role->name === User::ROLE_SUPER_ADMIN) {
            return redirect()->route('roles.index')->with('error', 'Super Admin role cannot be modified.');
        }

        $data = $request->validated();

        DB::transaction(function () use ($role, $data) {
            $oldPerms = $role->permissions()->pluck('name')->sort()->values()->all();
            $newPerms = collect($data['permissions'] ?? [])->sort()->values()->all();

            $role->update(['name' => $data['name']]);
            $role->syncPermissions($newPerms);

            activity('users')
                ->performedOn($role)
                ->event('updated')
                ->withProperties([
                    'old' => ['permissions' => $oldPerms],
                    'attributes' => ['permissions' => $newPerms],
                    'ip_address' => request()?->ip(),
                ])
                ->log("Updated permissions for role \"{$role->name}\" (".count($newPerms).' permission(s))');
        });

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        return redirect()
            ->route('roles.index')
            ->with('success', "Role \"{$role->name}\" updated.");
    }

    public function destroy(Role $role): RedirectResponse
    {
        if ($role->name === User::ROLE_SUPER_ADMIN) {
            return back()->with('error', 'Super Admin role cannot be deleted.');
        }

        if ($role->users()->exists()) {
            return back()->with('error', 'Reassign users before deleting this role.');
        }

        $name = $role->name;
        $role->delete();
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        return redirect()
            ->route('roles.index')
            ->with('success', "Role \"{$name}\" deleted.");
    }
}
