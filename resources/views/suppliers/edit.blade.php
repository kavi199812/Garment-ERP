<x-app-layout title="Edit Supplier">
    <x-slot name="header">Edit Supplier</x-slot>
    <x-slot name="subheader">{{ $supplier->name }}</x-slot>

    <x-slot name="actions">
        <a href="{{ route('suppliers.show', $supplier) }}" class="inline-flex items-center gap-1.5 rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">
            <x-icon name="arrow-left" class="h-4 w-4" />
            Back
        </a>
    </x-slot>

    <form method="POST" action="{{ route('suppliers.update', $supplier) }}" class="card max-w-3xl p-6">
        @csrf
        @method('PUT')
        @include('suppliers._form')

        <div class="mt-6 flex items-center justify-end gap-3 border-t border-slate-100 pt-5">
            <a href="{{ route('suppliers.show', $supplier) }}" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">Cancel</a>
            <x-primary-button>Update Supplier</x-primary-button>
        </div>
    </form>
</x-app-layout>
