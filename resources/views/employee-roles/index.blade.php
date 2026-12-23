<x-app-layout title="Employee Roles & Daily Rates">
    <x-slot name="header">Employee Roles &amp; Daily Rates</x-slot>
    <x-slot name="subheader">Define factory designations and default daily wage rates.</x-slot>

    <x-slot name="actions">
        <a href="{{ route('employee-roles.create') }}"
           class="inline-flex items-center gap-1.5 rounded-lg bg-brand-600 px-3.5 py-2 text-sm font-medium text-white shadow-sm hover:bg-brand-500">
            <x-icon name="plus" class="h-4 w-4" />
            Add Role
        </a>
    </x-slot>

    <div class="card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-left text-xs font-medium uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="px-5 py-3">Role Name</th>
                        <th class="px-5 py-3">Description</th>
                        <th class="px-5 py-3 text-right">Default Daily Rate</th>
                        <th class="px-5 py-3 text-right">Employees</th>
                        <th class="px-5 py-3">Status</th>
                        <th class="px-5 py-3 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 bg-white">
                    @forelse ($roles as $role)
                        <tr class="hover:bg-slate-50">
                            <td class="px-5 py-3.5 font-medium text-slate-900">{{ $role->name }}</td>
                            <td class="px-5 py-3.5 text-slate-600">{{ $role->description ?: '—' }}</td>
                            <td class="px-5 py-3.5 text-right font-semibold text-slate-900">{{ number_format((float) $role->default_salary, 2) }}</td>
                            <td class="px-5 py-3.5 text-right text-slate-600">{{ $role->employees_count }}</td>
                            <td class="px-5 py-3.5">
                                <span @class([
                                    'inline-flex rounded-full px-2 py-0.5 text-xs font-medium',
                                    'bg-emerald-50 text-emerald-700' => $role->is_active,
                                    'bg-slate-100 text-slate-600' => ! $role->is_active,
                                ])>{{ $role->is_active ? 'Active' : 'Inactive' }}</span>
                            </td>
                            <td class="px-5 py-3.5 text-right">
                                <div class="inline-flex items-center justify-end gap-1.5">
                                    <a href="{{ route('employee-roles.edit', $role) }}" title="Edit"
                                       class="rounded-md p-1.5 text-slate-500 hover:bg-slate-100 hover:text-brand-600">
                                        <x-icon name="pencil" class="h-4 w-4" />
                                    </a>
                                    <form method="POST" action="{{ route('employee-roles.destroy', $role) }}"
                                          onsubmit="return confirm('Delete role {{ addslashes($role->name) }}?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" title="Delete" class="rounded-md p-1.5 text-slate-500 hover:bg-rose-50 hover:text-rose-600">
                                            <x-icon name="trash" class="h-4 w-4" />
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-5 py-12 text-center text-slate-400">No employee roles configured.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</x-app-layout>
