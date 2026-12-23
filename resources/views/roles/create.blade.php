<x-app-layout title="Create Role">
    <x-slot name="header">Create Role</x-slot>
    <x-slot name="subheader">Define a custom role and select its exact module permissions.</x-slot>
    <x-slot name="actions">
        <a href="{{ route('roles.index') }}" class="inline-flex items-center gap-1.5 rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">
            <x-icon name="arrow-left" class="h-4 w-4" /> Back
        </a>
    </x-slot>

    <form method="POST" action="{{ route('roles.store') }}" class="space-y-6">
        @csrf
        @include('roles._form')
        <div class="flex items-center justify-end gap-3">
            <a href="{{ route('roles.index') }}" class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">Cancel</a>
            <x-primary-button>Save Role</x-primary-button>
        </div>
    </form>
</x-app-layout>
