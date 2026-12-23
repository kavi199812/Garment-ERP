<x-app-layout title="Roles & Permissions">
    <x-slot name="header">Roles &amp; Permissions</x-slot>
    <x-slot name="subheader">Create custom roles and assign granular module permissions via checkbox matrix.</x-slot>

    <x-slot name="actions">
        @can('users.manage')
            <a href="{{ route('users.index') }}" class="inline-flex items-center gap-1.5 rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">
                User Accounts
            </a>
        @endcan
        <a href="{{ route('roles.create') }}" class="inline-flex items-center gap-1.5 rounded-lg bg-brand-600 px-3.5 py-2 text-sm font-medium text-white shadow-sm hover:bg-brand-500">
            <x-icon name="plus" class="h-4 w-4" /> Create Role
        </a>
    </x-slot>

    <div class="card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-left text-xs font-medium uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="px-5 py-3">Role Name</th>
                        <th class="px-5 py-3 text-right">Permissions</th>
                        <th class="px-5 py-3 text-right">Assigned Users</th>
                        <th class="px-5 py-3 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 bg-white">
                    @foreach ($roles as $role)
                        @php($isSuper = $role->name === \App\Models\User::ROLE_SUPER_ADMIN)
                        <tr class="hover:bg-slate-50">
                            <td class="px-5 py-3.5 font-medium text-slate-900">
                                {{ $role->name }}
                                @if ($isSuper)
                                    <span class="ml-2 rounded-full bg-brand-100 px-2 py-0.5 text-[11px] font-semibold text-brand-700">Full Access (All Permissions)</span>
                                @endif
                            </td>
                            <td class="px-5 py-3.5 text-right text-slate-600">{{ $isSuper ? 'All (Bypass)' : $role->permissions_count }}</td>
                            <td class="px-5 py-3.5 text-right text-slate-600">{{ $role->users_count }}</td>
                            <td class="px-5 py-3.5 text-right">
                                @if ($isSuper)
                                    <span class="text-xs text-slate-400">System Protected</span>
                                @else
                                    <div class="inline-flex items-center justify-end gap-1.5">
                                        <a href="{{ route('roles.edit', $role) }}" class="rounded-md px-2.5 py-1 text-xs font-medium text-brand-600 hover:bg-brand-50">Edit Permissions</a>
                                        <form method="POST" action="{{ route('roles.destroy', $role) }}" onsubmit="return confirm('Delete role {{ addslashes($role->name) }}?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="rounded-md p-1.5 text-slate-500 hover:bg-rose-50 hover:text-rose-600">
                                                <x-icon name="trash" class="h-4 w-4" />
                                            </button>
                                        </form>
                                    </div>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</x-app-layout>
