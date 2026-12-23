<x-app-layout title="Expense Categories">
    <x-slot name="header">Expense Categories</x-slot>
    <x-slot name="subheader">Manage operating expense categories. System categories (Salaries, Raw Materials) are protected for auto-sync.</x-slot>

    <div class="grid grid-cols-1 gap-6 xl:grid-cols-3">
        <form method="POST" action="{{ route('expense-categories.store') }}" class="card h-fit p-5 space-y-4">
            @csrf
            <h2 class="text-base font-semibold text-slate-900">Add Category</h2>
            <div>
                <x-input-label for="name" :value="__('Category Name *')" />
                <x-text-input id="name" name="name" type="text" class="mt-1 block w-full" :value="old('name')" placeholder="e.g. Transport, Packaging" required />
                <x-input-error :messages="$errors->get('name')" class="mt-1" />
            </div>
            <div>
                <x-input-label for="description" :value="__('Description')" />
                <x-text-input id="description" name="description" type="text" class="mt-1 block w-full" :value="old('description')" />
            </div>
            <x-primary-button class="w-full justify-center">Add Category</x-primary-button>
        </form>

        <div class="card overflow-hidden xl:col-span-2">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-left text-xs font-medium uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="px-5 py-3">Category</th>
                        <th class="px-5 py-3">Type</th>
                        <th class="px-5 py-3 text-right">Expenses</th>
                        <th class="px-5 py-3 text-right">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 bg-white">
                    @foreach ($categories as $cat)
                        <tr class="hover:bg-slate-50">
                            <td class="px-5 py-3.5">
                                <p class="font-medium text-slate-900">{{ $cat->name }}</p>
                                @if ($cat->description)
                                    <p class="text-xs text-slate-400">{{ $cat->description }}</p>
                                @endif
                            </td>
                            <td class="px-5 py-3.5">
                                @if ($cat->is_system)
                                    <span class="inline-flex rounded-full bg-brand-50 px-2 py-0.5 text-xs font-medium text-brand-700">System Auto-Sync</span>
                                @else
                                    <span class="inline-flex rounded-full bg-slate-100 px-2 py-0.5 text-xs font-medium text-slate-600">Manual</span>
                                @endif
                            </td>
                            <td class="px-5 py-3.5 text-right text-slate-600">{{ $cat->expenses_count }}</td>
                            <td class="px-5 py-3.5 text-right">
                                @if (! $cat->is_system && $cat->expenses_count === 0)
                                    <form method="POST" action="{{ route('expense-categories.destroy', $cat) }}" onsubmit="return confirm('Delete category {{ addslashes($cat->name) }}?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="text-xs font-medium text-rose-600 hover:text-rose-500">Delete</button>
                                    </form>
                                @else
                                    <span class="text-xs text-slate-400">Protected</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</x-app-layout>
