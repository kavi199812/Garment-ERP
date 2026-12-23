<x-app-layout title="Edit Employee">
    <x-slot name="header">Edit Employee</x-slot>
    <x-slot name="subheader">{{ $employee->name }} ({{ $employee->employee_code }})</x-slot>

    <x-slot name="actions">
        <a href="{{ route('employees.show', $employee) }}" class="inline-flex items-center gap-1.5 rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">
            <x-icon name="arrow-left" class="h-4 w-4" />
            Back
        </a>
    </x-slot>

    <form method="POST" action="{{ route('employees.update', $employee) }}" class="card max-w-3xl p-6">
        @csrf
        @method('PUT')
        @include('employees._form')

        <div class="mt-6 flex items-center justify-end gap-3 border-t border-slate-100 pt-5">
            <a href="{{ route('employees.show', $employee) }}" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">Cancel</a>
            <x-primary-button>Update Employee</x-primary-button>
        </div>
    </form>
</x-app-layout>
