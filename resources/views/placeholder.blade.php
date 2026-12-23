<x-app-layout :title="$title">
    <x-slot name="header">{{ $title }}</x-slot>
    <x-slot name="subheader">{{ $section }}</x-slot>

    <div class="card flex flex-col items-center justify-center px-6 py-20 text-center">
        <span class="flex h-14 w-14 items-center justify-center rounded-full bg-brand-50 text-brand-600">
            <x-icon name="wrench" class="h-7 w-7" />
        </span>
        <h2 class="mt-4 text-lg font-semibold text-slate-900">{{ $title }} module is coming in the next phase</h2>
        <p class="mt-2 max-w-md text-sm text-slate-500">
            The database schema, models and permissions for this module are already in place.
            Screens and workflows will be added in an upcoming release.
        </p>
        <a href="{{ route('dashboard') }}" class="mt-6 text-sm font-medium text-brand-600 hover:text-brand-500">&larr; Back to dashboard</a>
    </div>
</x-app-layout>
