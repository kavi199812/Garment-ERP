<x-app-layout title="Add Employee">
    <x-slot name="header">Add Employee</x-slot>
    <x-slot name="subheader">Register a factory worker and map their biometric fingerprint ID.</x-slot>

    <x-slot name="actions">
        <a href="{{ route('employees.index') }}" class="inline-flex items-center gap-1.5 rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">
            <x-icon name="arrow-left" class="h-4 w-4" />
            Back
        </a>
    </x-slot>

    <form method="POST" action="{{ route('employees.store') }}" class="card max-w-3xl p-6">
        @csrf
        @include('employees._form')

        <div class="mt-6 flex items-center justify-end gap-3 border-t border-slate-100 pt-5">
            <a href="{{ route('employees.index') }}" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">Cancel</a>
            <x-primary-button>Save Employee</x-primary-button>
        </div>
    </form>
</x-app-layout>
