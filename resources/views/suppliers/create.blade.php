<x-app-layout title="Add Supplier">
    <x-slot name="header">Add Supplier</x-slot>
    <x-slot name="subheader">Create a new raw material supplier profile.</x-slot>

    <x-slot name="actions">
        <a href="{{ route('suppliers.index') }}" class="inline-flex items-center gap-1.5 rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">
            <x-icon name="arrow-left" class="h-4 w-4" />
            Back
        </a>
    </x-slot>

    <form method="POST" action="{{ route('suppliers.store') }}" class="card max-w-3xl p-6">
        @csrf
        @include('suppliers._form')

        <div class="mt-6 flex items-center justify-end gap-3 border-t border-slate-100 pt-5">
            <a href="{{ route('suppliers.index') }}" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">Cancel</a>
            <x-primary-button>Save Supplier</x-primary-button>
        </div>
    </form>
</x-app-layout>
