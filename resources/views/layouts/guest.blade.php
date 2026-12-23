<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ config('app.name', 'Garment ERP') }}</title>

        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=inter:400,500,600,700&display=swap" rel="stylesheet" />

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="h-full font-sans text-slate-800 antialiased">
        <div class="grid min-h-full lg:grid-cols-2">
            {{-- Brand panel --}}
            <div class="relative hidden overflow-hidden bg-slate-900 lg:flex lg:flex-col lg:justify-between lg:p-12">
                <div class="absolute inset-0 bg-gradient-to-br from-brand-700/40 via-slate-900 to-slate-900"></div>
                <div class="absolute -right-24 -top-24 h-96 w-96 rounded-full bg-brand-600/20 blur-3xl"></div>

                <div class="relative flex items-center gap-3">
                    <span class="flex h-10 w-10 items-center justify-center rounded-lg bg-brand-600 text-white">
                        <x-icon name="scissors" class="h-6 w-6" />
                    </span>
                    <span class="text-lg font-semibold text-white">{{ config('app.name') }}</span>
                </div>

                <div class="relative">
                    <h2 class="text-3xl font-semibold leading-tight text-white">Production, inventory, sales<br>and payroll — in one place.</h2>
                    <p class="mt-4 max-w-md text-slate-400">Authorised personnel only. All activity on this system is logged.</p>
                </div>

                <p class="relative text-xs text-slate-500">&copy; {{ now()->year }} {{ config('app.name') }}</p>
            </div>

            {{-- Form panel --}}
            <div class="flex items-center justify-center bg-slate-50 px-6 py-12">
                <div class="w-full max-w-sm">
                    <div class="mb-8 flex items-center gap-3 lg:hidden">
                        <span class="flex h-10 w-10 items-center justify-center rounded-lg bg-brand-600 text-white">
                            <x-icon name="scissors" class="h-6 w-6" />
                        </span>
                        <span class="text-lg font-semibold text-slate-900">{{ config('app.name') }}</span>
                    </div>

                    {{ $slot }}
                </div>
            </div>
        </div>
    </body>
</html>
