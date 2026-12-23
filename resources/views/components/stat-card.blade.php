@props(['label', 'value', 'icon', 'hint' => null, 'color' => 'brand'])

@php
    $tones = [
        'brand' => 'bg-brand-50 text-brand-600 ring-brand-100',
        'emerald' => 'bg-emerald-50 text-emerald-600 ring-emerald-100',
        'amber' => 'bg-amber-50 text-amber-600 ring-amber-100',
        'rose' => 'bg-rose-50 text-rose-600 ring-rose-100',
        'sky' => 'bg-sky-50 text-sky-600 ring-sky-100',
    ];
    $accents = [
        'brand' => 'border-t-brand-500',
        'emerald' => 'border-t-emerald-500',
        'amber' => 'border-t-amber-500',
        'rose' => 'border-t-rose-500',
        'sky' => 'border-t-sky-500',
    ];
@endphp

<div {{ $attributes->merge(['class' => 'card flex flex-col justify-between border-t-2 p-4 sm:p-5 '.($accents[$color] ?? $accents['brand'])]) }}>
    <div class="flex items-center justify-between gap-2">
        <p class="truncate text-xs font-semibold uppercase tracking-wider text-slate-500">{{ $label }}</p>
        <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg ring-1 {{ $tones[$color] ?? $tones['brand'] }}">
            <x-icon :name="$icon" class="h-4 w-4" />
        </span>
    </div>

    <p class="mt-3 text-xl font-bold tracking-tight text-slate-900 tabular-nums sm:text-2xl">{{ $value }}</p>

    @if ($hint)
        <p class="mt-2 truncate text-xs text-slate-400" title="{{ $hint }}">{{ $hint }}</p>
    @endif
</div>
