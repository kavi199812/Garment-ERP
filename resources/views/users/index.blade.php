<x-app-layout title="User Accounts">
    <x-slot name="header">User Accounts</x-slot>
    <x-slot name="subheader">Manually manage ERP user logins, roles, active status, and Quick PIN access.</x-slot>

    <x-slot name="actions">
        @can('roles.manage')
            <a href="{{ route('roles.index') }}" class="inline-flex items-center gap-1.5 rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">
                Roles &amp; Permissions
            </a>
        @endcan
        <a href="{{ route('users.create') }}" class="inline-flex items-center gap-1.5 rounded-lg bg-brand-600 px-3.5 py-2 text-sm font-medium text-white shadow-sm hover:bg-brand-500">
            <x-icon name="plus" class="h-4 w-4" /> Create User
        </a>
    </x-slot>

    <form method="GET" action="{{ route('users.index') }}" class="card mb-6 p-4">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center">
            <div class="relative flex-1">
                <x-icon name="search" class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" />
                <input type="text" name="search" value="{{ $search }}" placeholder="Search users by name or email..."
                       class="w-full rounded-lg border-slate-300 pl-9 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">
            </div>
            <button type="submit" class="rounded-lg bg-slate-900 px-4 py-2 text-sm font-medium text-white hover:bg-slate-800">Search</button>
            @if ($search !== '')
                <a href="{{ route('users.index') }}" class="rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-600 hover:bg-slate-50">Reset</a>
            @endif
        </div>
    </form>

    <div class="card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-left text-xs font-medium uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="px-5 py-3">User</th>
                        <th class="px-5 py-3">Role</th>
                        <th class="px-5 py-3">PIN Login</th>
                        <th class="px-5 py-3">Status</th>
                        <th class="px-5 py-3">Last Login</th>
                        <th class="px-5 py-3 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 bg-white">
                    @foreach ($users as $user)
                        @php($roleName = $user->roles->first()?->name ?? 'Unassigned')
                        <tr class="hover:bg-slate-50">
                            <td class="px-5 py-3.5">
                                <p class="font-medium text-slate-900">{{ $user->name }}</p>
                                <p class="text-xs text-slate-400">{{ $user->email }}</p>
                            </td>
                            <td class="px-5 py-3.5">
                                <span @class([
                                    'inline-flex rounded-full px-2.5 py-0.5 text-xs font-medium',
                                    'bg-brand-100 text-brand-800' => $roleName === \App\Models\User::ROLE_SUPER_ADMIN,
                                    'bg-slate-100 text-slate-700' => $roleName !== \App\Models\User::ROLE_SUPER_ADMIN,
                                ])>{{ $roleName }}</span>
                            </td>
                            <td class="px-5 py-3.5">
                                @if ($user->pin_enabled && ! empty($user->login_pin))
                                    <span class="inline-flex rounded-full bg-emerald-50 px-2 py-0.5 text-xs font-medium text-emerald-700">Enabled</span>
                                @else
                                    <span class="text-xs text-slate-400">Off</span>
                                @endif
                            </td>
                            <td class="px-5 py-3.5">
                                <span @class([
                                    'inline-flex rounded-full px-2 py-0.5 text-xs font-medium',
                                    'bg-emerald-50 text-emerald-700' => $user->is_active,
                                    'bg-rose-50 text-rose-700' => ! $user->is_active,
                                ])>{{ $user->is_active ? 'Active' : 'Inactive' }}</span>
                            </td>
                            <td class="px-5 py-3.5 text-xs text-slate-500">{{ $user->last_login_at?->diffForHumans() ?? 'Never' }}</td>
                            <td class="px-5 py-3.5 text-right">
                                @if (! $user->isSuperAdmin() || auth()->user()->isSuperAdmin())
                                    <div class="inline-flex items-center justify-end gap-1.5">
                                        <a href="{{ route('users.edit', $user) }}" title="Edit" class="rounded-md p-1.5 text-slate-500 hover:bg-slate-100 hover:text-brand-600">
                                            <x-icon name="pencil" class="h-4 w-4" />
                                        </a>
                                        @if (! auth()->user()->is($user))
                                            <form method="POST" action="{{ route('users.destroy', $user) }}" onsubmit="return confirm('Delete user {{ addslashes($user->name) }}?')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" title="Delete" class="rounded-md p-1.5 text-slate-500 hover:bg-rose-50 hover:text-rose-600">
                                                    <x-icon name="trash" class="h-4 w-4" />
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                @else
                                    <span class="text-xs text-slate-400">Protected</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @if ($users->hasPages())
            <div class="border-t border-slate-200 px-5 py-3">{{ $users->links() }}</div>
        @endif
    </div>
</x-app-layout>
