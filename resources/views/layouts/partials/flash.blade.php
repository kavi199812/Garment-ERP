@foreach (['success' => 'emerald', 'error' => 'rose', 'warning' => 'amber', 'info' => 'sky'] as $key => $color)
    @if (session($key))
        <div x-data="{ show: true }" x-show="show" x-transition x-init="setTimeout(() => show = false, 6000)"
             @class([
                 'mb-6 flex items-start gap-3 rounded-lg border px-4 py-3 text-sm',
                 'border-emerald-200 bg-emerald-50 text-emerald-800' => $color === 'emerald',
                 'border-rose-200 bg-rose-50 text-rose-800' => $color === 'rose',
                 'border-amber-200 bg-amber-50 text-amber-800' => $color === 'amber',
                 'border-sky-200 bg-sky-50 text-sky-800' => $color === 'sky',
             ])
             role="alert">
            <span class="flex-1">{{ session($key) }}</span>
            <button type="button" @click="show = false" class="opacity-60 hover:opacity-100" aria-label="Dismiss">
                <x-icon name="x" class="h-4 w-4" />
            </button>
        </div>
    @endif
@endforeach

@if ($errors->any() && ! request()->routeIs('profile.*'))
    <div class="mb-6 rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800" role="alert">
        <p class="font-medium">Please fix the following errors:</p>
        <ul class="mt-1 list-inside list-disc">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif
