<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full bg-slate-50">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ isset($title) ? $title.' · ' : '' }}{{ config('app.name', 'Garment ERP') }}</title>

        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=inter:400,500,600,700&display=swap" rel="stylesheet" />

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="h-full font-sans text-slate-800 antialiased" x-data="adminLayout" @keydown.escape.window="mobileOpen = false">

        {{-- Mobile backdrop --}}
        <div x-cloak x-show="mobileOpen" x-transition.opacity @click="mobileOpen = false"
             class="fixed inset-0 z-40 bg-slate-900/60 backdrop-blur-sm lg:hidden"></div>

        @include('layouts.partials.sidebar')

        {{-- Main column --}}
        <div class="flex min-h-full flex-col transition-[padding] duration-300 ease-in-out print:!pl-0"
             :class="collapsed ? 'lg:pl-20' : 'lg:pl-64'">

            @include('layouts.partials.topbar')

            <main class="flex-1 px-4 py-6 sm:px-6 lg:px-8 print:p-0">
                @isset($header)
                    <div class="mb-6 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between print:hidden">
                        <div>
                            <h1 class="text-2xl font-semibold tracking-tight text-slate-900">{{ $header }}</h1>
                            @isset($subheader)
                                <p class="mt-1 text-sm text-slate-500">{{ $subheader }}</p>
                            @endisset
                        </div>
                        @isset($actions)
                            <div class="flex items-center gap-2">{{ $actions }}</div>
                        @endisset
                    </div>
                @endisset

                @include('layouts.partials.flash')

                {{ $slot }}
            </main>

            <footer class="border-t border-slate-200 px-4 py-4 text-xs text-slate-400 sm:px-6 lg:px-8 print:hidden">
                &copy; {{ now()->year }} {{ config('app.name') }} &middot; Internal use only
            </footer>
        </div>

        @stack('scripts')
    </body>
</html>
