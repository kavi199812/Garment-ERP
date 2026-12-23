<x-app-layout :title="'Edit Role — '.$role->name">
    <x-slot name="header">Edit Role: {{ $role->name }}</x-slot>
    <x-slot name="subheader">Update permissions for this role. Changes apply immediately to assigned users.</x-slot>
    <x-slot name="actions">
        <a href="{{ route('roles.index') }}" class="inline-flex items-center gap-1.5 rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">
            <x-icon name="arrow-left" class="h-4 w-4" /> Back
        </a>
    </x-slot>

    <form method="POST" action="{{ route('roles.update', $role) }}" class="space-y-6">
        @csrf
        @method('PUT')
        @include('roles._form')
        <div class="flex items-center justify-end gap-3">
            <a href="{{ route('roles.index') }}" class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">Cancel</a>
            <x-primary-button>Update Role</x-primary-button>
        </div>
    </form>
</x-app-layout>
